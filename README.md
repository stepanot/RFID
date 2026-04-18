# Smart RFID Attendance System

Procedural PHP + MySQL + Tailwind CSS + Arduino IDE C++ project for automating attendance with RFID scanning.

## Specific Objectives Covered

1. Implement RFID scanner to reduce human error in attendance recording.
2. Cut data entry time by 80% using automated RFID attendance tracking.
3. Secure attendance data by storing and auditing scans digitally in MySQL.

The dashboard computes the speed gain using:

- Manual entry baseline: 25 seconds
- RFID scan baseline: 4 seconds
- Reduction: 84%

## Stack

- PHP (non-OOP, procedural style)
- MySQL (InnoDB)
- Tailwind CSS (CDN)
- Arduino IDE C++ (ESP8266/ESP32 + MFRC522)

## Project Structure

- `api/` - JSON endpoints for scan capture and live logs
- `assets/js/` - frontend logic
- `config/` - app constants and DB connection
- `database/` - SQL schema and sample seed
- `includes/` - shared auth and helper functions
- `arduino/rfid_attendance/` - Arduino IDE sketch

## Setup

1. Create database schema:

```sql
SOURCE database/schema.sql;
SOURCE database/seed.sql;
```

2. Update `config/app.php`:

- DB credentials (`DB_HOST`, `DB_USER`, `DB_PASS`, `DB_NAME`)
- `RFID_DEVICE_TOKEN` with a strong random string
- `ALLOW_PRIVATE_ESP32_NO_TOKEN` (`true` to accept ESP32 scans on private LAN without token)
- Change admin credentials before production

3. Access app in browser:

- URL: `http://localhost/Smart/login.php`
- Default username: `admin`
- Default password: `smart2026!`

4. Update Arduino sketch (`arduino/rfid_attendance/rfid_attendance.ino`):

- `WIFI_SSID`
- `WIFI_PASSWORD`
- `SERVER_IP`
- `SERVER_PORT`
- `SERVER_URL` (recommended route: `/api/scan`)

The web system supports the current ESP32 payload directly, so no payload-structure changes are required in the sketch.
If you want to enforce token auth for device scans, set `ALLOW_PRIVATE_ESP32_NO_TOKEN` to `false` in `config/app.php` and include `device_token` in scanner requests.

5. Upload sketch and scan RFID cards.

## API Example (Scanner)

Primary ESP32-compatible endpoint:

`POST /api/scan`

ESP32 payload (accepted as-is):

```json
{
  "rfid": "A1B2C3D4",
  "student_name": "Unknown",
  "subject": "CS101",
  "timestamp": "2026-04-18T07:35:00",
  "status": "late",
  "minutes_late": 5
}
```

Web simulator / token-secured payload (also accepted):

```json
{
  "uid": "A1B2C3D4",
  "device_token": "YOUR_SECURE_DEVICE_TOKEN",
  "source": "ESP32_GATE_1"
}
```

## Security Notes

- Uses prepared statements to prevent SQL injection.
- Requires either:
  - valid admin session + CSRF token, or
  - valid scanner `device_token`, or
  - private-network ESP32 payload when `ALLOW_PRIVATE_ESP32_NO_TOKEN` is enabled.
- Stores every scan in `scan_logs` for traceability.

## Attendance Rules

- 1st valid scan of day = `IN`
- 2nd valid scan of day = `OUT`
- Additional scans same day = `DUPLICATE`
- Unknown UID = `UNKNOWN`
- Inactive card = `DENIED`
