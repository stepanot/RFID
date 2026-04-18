// ============================================================
// SKSU RFID Attendance System - ESP32
// ============================================================

#include <WiFi.h>
#include <WebServer.h>
#include <HTTPClient.h>
#include <ArduinoJson.h>
#include <SPI.h>
#include <MFRC522.h>
#include <Wire.h>
#include <LiquidCrystal_I2C.h>
#include <time.h>

// ============================================================
// CONFIGURATION
// ============================================================

const char* WIFI_SSID        = "realme C53";
const char* WIFI_PASSWORD    = "12345678";
const int   SERVER_PORT      = 3000;
const char* SERVER_IP        = "10.252.241.107";
const char* SERVER_URL       = "http://10.252.241.107:3000/api/scan";
const char* NTP_SERVER       = "pool.ntp.org";
const long  GMT_OFFSET       = 28800;

// ============================================================
// PINS
// ============================================================

#define RST_PIN     22
#define SS_PIN      21
#define LCD_ADDR    0x27
#define LCD_COLS    16
#define LCD_ROWS    2
#define BUZZER_PIN  5
#define LED_GREEN   2
#define LED_RED     4

// ============================================================
// OBJECTS
// ============================================================

WebServer server(SERVER_PORT);
MFRC522 rfid(SS_PIN, RST_PIN);
LiquidCrystal_I2C lcd(LCD_ADDR, LCD_COLS, LCD_ROWS);

// ============================================================
// GLOBAL STATE
// ============================================================

unsigned long lastScan = 0;
const unsigned long SCAN_DEBOUNCE = 2000;
bool wifiConnected = false;

struct AttendanceRecord {
  char rfidTag[20];
  char studentName[50];
  char subjectCode[10];
  char timestamp[25];
  int  minutesLate;
  char status[10];
};

AttendanceRecord scanLog[100];
int scanCount = 0;
const int MAX_SCANS = 100;

// ============================================================
// SETUP
// ============================================================

void setup() {
  Serial.begin(115200);

  pinMode(BUZZER_PIN, OUTPUT);
  pinMode(LED_GREEN,  OUTPUT);
  pinMode(LED_RED,    OUTPUT);

  Wire.begin(26, 27);
  lcd.init();
  lcd.backlight();
  lcd.setCursor(0, 0);
  lcd.print("SKSU Attendance");
  lcd.setCursor(0, 1);
  lcd.print("Starting...");

  SPI.begin(18, 19, 23);
  rfid.PCD_Init();

  connectToWiFi();
  if (wifiConnected) {
    setupNTP();
    setupWebRoutes();
    server.begin();
  }

  lcd.clear();
  lcd.setCursor(0, 0);
  lcd.print("Ready to Scan");
  lcd.setCursor(0, 1);
  if (wifiConnected) {
    lcd.print("Server: OK");
  } else {
    lcd.print("WiFi: FAIL");
  }

  beepSuccess();
}

// ============================================================
// LOOP
// ============================================================

void loop() {
  if (wifiConnected) server.handleClient();
  handleRFIDScanning();
}

// ============================================================
// RFID
// ============================================================

void handleRFIDScanning() {
  if (!rfid.PICC_IsNewCardPresent()) return;
  if (!rfid.PICC_ReadCardSerial())   return;
  if (millis() - lastScan < SCAN_DEBOUNCE) return;
  lastScan = millis();

  String tag = "";
  for (byte i = 0; i < rfid.uid.size; i++) {
    if (rfid.uid.uidByte[i] < 0x10) tag += "0";
    tag += String(rfid.uid.uidByte[i], HEX);
  }
  tag.toUpperCase();

  time_t now; time(&now);
  struct tm* t = localtime(&now);
  char timestamp[25];
  strftime(timestamp, sizeof(timestamp), "%Y-%m-%dT%H:%M:%S", t);

  processRFIDScan(tag, String(timestamp));
  rfid.PICC_HaltA();
  rfid.PCD_StopCrypto1();
}

// ============================================================
// PROCESS SCAN
// ============================================================

void sendScanToServer(String tag, String timestamp, String status, int minutesLate) {
  if (!wifiConnected) {
    Serial.println("[SERVER] WiFi not connected!");
    return;
  }
  
  HTTPClient http;
  http.begin(SERVER_URL);
  http.addHeader("Content-Type", "application/json");
  
  StaticJsonDocument<256> doc;
  doc["rfid"] = tag;
  doc["student_name"] = "Unknown";
  doc["subject"] = "CS101";
  doc["timestamp"] = timestamp;
  doc["status"] = status;
  doc["minutes_late"] = minutesLate;
  
  String payload;
  serializeJson(doc, payload);
  
  int httpCode = http.POST(payload);
  
  if (httpCode == 200) {
    Serial.println("[SERVER] Scan sent successfully!");
  } else {
    Serial.println("[SERVER] Failed! Code: " + String(httpCode));
  }
  
  http.end();
}

void processRFIDScan(String tag, String timestamp) {
  if (scanCount >= MAX_SCANS) return;

  int hour   = atoi(timestamp.c_str() + 11);
  int minute = atoi(timestamp.c_str() + 14);
  int totalMins = hour * 60 + minute;
  int late      = totalMins - 450; // 7:30 AM baseline

  String status = "present";
  if (late > 10) status = "late";
  if (late > 60) status = "absent";
  int minsLate = max(0, late);

  strcpy(scanLog[scanCount].rfidTag,     tag.c_str());
  strcpy(scanLog[scanCount].studentName, "Unknown");
  strcpy(scanLog[scanCount].subjectCode, "CS101");
  strcpy(scanLog[scanCount].timestamp,   timestamp.c_str());
  strcpy(scanLog[scanCount].status,      status.c_str());
  scanLog[scanCount].minutesLate = minsLate;
  scanCount++;

  Serial.println("[SCAN] " + tag + " | " + status + " | +" + String(minsLate) + "m");
  
  // Send to server
  sendScanToServer(tag, timestamp, status, minsLate);

  lcd.clear();
  lcd.setCursor(0, 0);
  lcd.print(tag.substring(0, 16));
  lcd.setCursor(0, 1);
  lcd.print(status + " +" + String(minsLate) + "m");

  if (status == "present") { beepSuccess(); flashLED(LED_GREEN, 2); }
  else                     { beepError();   flashLED(LED_RED,   2); }
}

// ============================================================
// WIFI
// ============================================================

void connectToWiFi() {
  WiFi.begin(WIFI_SSID, WIFI_PASSWORD);
  int attempts = 0;
  while (WiFi.status() != WL_CONNECTED && attempts < 20) {
    delay(500); attempts++;
  }
  wifiConnected = (WiFi.status() == WL_CONNECTED);
  if (wifiConnected) {
    Serial.println("[WiFi] Connected!");
    Serial.println("[WiFi] IP: " + WiFi.localIP().toString());
    Serial.println("[Server] Connecting to: " + String(SERVER_URL));
  } else {
    Serial.println("[WiFi] Offline mode.");
  }
}

// ============================================================
// NTP
// ============================================================

void setupNTP() {
  configTime(GMT_OFFSET, 0, NTP_SERVER);
  struct tm t;
  int tries = 0;
  while (!getLocalTime(&t) && tries < 10) { delay(500); tries++; }
  Serial.println("[NTP] Time synced.");
}

// ============================================================
// WEB ROUTES
// ============================================================

void setupWebRoutes() {
  server.on("/", HTTP_GET, []() {
    server.send(200, "text/html",
      "<h2>SKSU RFID Attendance</h2>"
      "<p>Scans: " + String(scanCount) + "</p>"
      "<a href='/api/logs'>View Logs</a>"
    );
  });

  server.on("/api/status", HTTP_GET, []() {
    StaticJsonDocument<256> doc;
    doc["scans"] = scanCount;
    doc["ip"]    = WiFi.localIP().toString();
    String out; serializeJson(doc, out);
    server.send(200, "application/json", out);
  });

  server.on("/api/logs", HTTP_GET, []() {
    StaticJsonDocument<4096> doc;
    JsonArray arr = doc.createNestedArray("logs");
    for (int i = 0; i < scanCount; i++) {
      JsonObject o = arr.createNestedObject();
      o["rfid"]         = scanLog[i].rfidTag;
      o["name"]         = scanLog[i].studentName;
      o["subject"]      = scanLog[i].subjectCode;
      o["timestamp"]    = scanLog[i].timestamp;
      o["status"]       = scanLog[i].status;
      o["minutes_late"] = scanLog[i].minutesLate;
    }
    String out; serializeJson(doc, out);
    server.send(200, "application/json", out);
  });

  server.on("/api/clear", HTTP_POST, []() {
    scanCount = 0;
    server.send(200, "application/json", "{\"msg\":\"cleared\"}");
  });
}

// ============================================================
// HELPERS
// ============================================================

void beep(int f, int d) {
  tone(BUZZER_PIN, f, d);
  delay(d);
  noTone(BUZZER_PIN);
}

void beepSuccess() { beep(1000, 150); }
void beepError()   { beep(400,  300); }

void flashLED(int pin, int times) {
  for (int i = 0; i < times; i++) {
    digitalWrite(pin, HIGH); delay(100);
    digitalWrite(pin, LOW);  delay(100);
  }
}