#include <SPI.h>
#include <MFRC522.h>
#include <Wire.h>
#include <Adafruit_GFX.h>
#include <Adafruit_SSD1306.h>
#include <WiFi.h>
#include <HTTPClient.h>
#include "secrets.h"

#ifndef WIFI_SSID
#error "Define WIFI_SSID in include/secrets.h"
#endif

#ifndef WIFI_PASSWORD
#error "Define WIFI_PASSWORD in include/secrets.h"
#endif

#ifndef RFID_API_URL
#error "Define RFID_API_URL in include/secrets.h"
#endif

#ifndef RFID_DEVICE_TOKEN
#error "Define RFID_DEVICE_TOKEN in include/secrets.h"
#endif

constexpr uint8_t RFID_SS_PIN = 13;
constexpr uint8_t RFID_RST_PIN = 26;
constexpr uint8_t OLED_SDA_PIN = 25;
constexpr uint8_t OLED_SCL_PIN = 22;
constexpr uint8_t BUZZER_PIN = 33;
constexpr uint8_t OLED_ADDRESS = 0x3C;
constexpr uint32_t SAME_CARD_COOLDOWN_MS = 3000;

constexpr int SCREEN_WIDTH = 128;
constexpr int SCREEN_HEIGHT = 64;

MFRC522 rfid(RFID_SS_PIN, RFID_RST_PIN);
Adafruit_SSD1306 display(SCREEN_WIDTH, SCREEN_HEIGHT, &Wire, -1);

String lastUid;
uint32_t lastScanTime = 0;
uint32_t resultShownAt = 0;
uint32_t lastStatusLogTime = 0;
bool showingResult = false;

void showMessage(const String &line1, const String &line2 = "");

String jsonValue(const String &body, const String &key) {
  const String marker = "\"" + key + "\":\"";
  const int start = body.indexOf(marker);
  if (start < 0) {
    return "";
  }

  const int valueStart = start + marker.length();
  const int valueEnd = body.indexOf('"', valueStart);
  return valueEnd < 0 ? "" : body.substring(valueStart, valueEnd);
}

bool connectWifi() {
  if (WiFi.status() == WL_CONNECTED) {
    return true;
  }

  WiFi.begin(WIFI_SSID, WIFI_PASSWORD);
  const uint32_t startedAt = millis();
  while (WiFi.status() != WL_CONNECTED && millis() - startedAt < 12000) {
    delay(250);
  }

  return WiFi.status() == WL_CONNECTED;
}

String sendAttendance(const String &uid) {
  if (!connectWifi()) {
    Serial.println("API_ERROR,WiFi tidak tersambung; scan belum terkirim.");
    return "wifi_error";
  }

  WiFiClient networkClient;
  HTTPClient http;
  if (!http.begin(networkClient, RFID_API_URL)) {
    Serial.println("API_ERROR,Tidak dapat membuka koneksi ke server.");
    return "connection_error";
  }

  http.setTimeout(5000);
  http.addHeader("Authorization", String("Bearer ") + RFID_DEVICE_TOKEN);
  http.addHeader("Content-Type", "application/json");
  const String payload = String("{\"uid\":\"") + uid + "\"}";
  const int responseCode = http.POST(payload);
  const String responseBody = responseCode > 0 ? http.getString() : "";
  http.end();

  if (responseCode < 200 || responseCode >= 300) {
    Serial.print("API_ERROR,HTTP ");
    Serial.println(responseCode);
    return "server_error";
  }

  const String status = jsonValue(responseBody, "status");
  Serial.print("API_STATUS,");
  Serial.println(status.length() ? status : "unknown");
  return status;
}

void showAttendanceResult(const String &status, const String &uid) {
  if (status == "recorded") {
    showMessage("HADIR TERCATAT", uid);
  } else if (status == "already_recorded") {
    showMessage("SUDAH ABSEN", uid);
  } else if (status == "registration_pending") {
    showMessage("DAFTAR DI WEB", uid);
  } else if (status == "card_disabled") {
    showMessage("KARTU NONAKTIF", uid);
  } else if (status == "no_active_event") {
    showMessage("TIDAK ADA", "KEGIATAN AKTIF");
  } else {
    showMessage("GAGAL KIRIM", "Cek WiFi / server");
  }
}

void showMessage(const String &line1, const String &line2) {
  display.clearDisplay();
  display.setTextSize(1);
  display.setTextColor(SSD1306_WHITE);
  display.setCursor(0, 12);
  display.println(line1);
  if (line2.length() > 0) {
    display.println();
    display.println(line2);
  }
  display.display();
}

String readCardUid() {
  String uid;
  for (byte i = 0; i < rfid.uid.size; i++) {
    if (rfid.uid.uidByte[i] < 0x10) {
      uid += '0';
    }
    uid += String(rfid.uid.uidByte[i], HEX);
    if (i + 1 < rfid.uid.size) {
      uid += ' ';
    }
  }
  uid.toUpperCase();
  return uid;
}

void setup() {
  Serial.begin(115200);
  pinMode(BUZZER_PIN, OUTPUT);

  SPI.begin(18, 27, 14, RFID_SS_PIN);
  rfid.PCD_Init();
  rfid.PCD_SetAntennaGain(MFRC522::RxGain_max);

  const byte rfidVersion = rfid.PCD_ReadRegister(MFRC522::VersionReg);
  Serial.print("RC522 version: 0x");
  Serial.println(rfidVersion, HEX);
  if (rfidVersion == 0x00 || rfidVersion == 0xFF) {
    Serial.println("ERROR: RC522 tidak merespons. Periksa wiring SPI dan daya 3V3.");
  } else {
    byte antennaState = rfid.PCD_ReadRegister(MFRC522::TxControlReg);
    if ((antennaState & 0x03) != 0x03) {
      Serial.println("Antena RC522 belum aktif, mencoba mengaktifkan...");
      rfid.PCD_AntennaOn();
      antennaState = rfid.PCD_ReadRegister(MFRC522::TxControlReg);
    }

    Serial.print("Status antena TX: ");
    Serial.println((antennaState & 0x03) == 0x03 ? "AKTIF" : "TIDAK AKTIF");
  }

  Wire.begin(OLED_SDA_PIN, OLED_SCL_PIN);
  if (!display.begin(SSD1306_SWITCHCAPVCC, OLED_ADDRESS)) {
    Serial.println("ERROR: OLED tidak terdeteksi. Periksa kabel dan alamat I2C.");
    while (true) {
      delay(1000);
    }
  }

  WiFi.mode(WIFI_STA);
  WiFi.setAutoReconnect(true);
  const bool wifiConnected = connectWifi();

  showMessage(wifiConnected ? "Scan kartu RFID" : "WiFi tidak aktif",
              wifiConnected ? "Dekatkan kartu" : "Periksa koneksi");
  Serial.println(wifiConnected ? "WiFi tersambung." : "WiFi belum tersambung.");
  Serial.println("Sistem absensi siap. Scanning kartu terus-menerus.");
  Serial.println("Format log: ABSEN,<UID>");
  Serial.println("Ketik rfidtest untuk tes kartu tanpa mencatat absensi.");
}

void loop() {
  static String serialCommand;
  while (Serial.available()) {
    const char input = static_cast<char>(Serial.read());
    if (input == '\r' || input == '\n') {
      serialCommand.trim();
      if (serialCommand.equalsIgnoreCase("test")) {
        Serial.println("SIMULASI,UID_TEST (bukan absensi sungguhan)");
        showMessage("SIMULASI SAJA", "UID TEST");
        showingResult = true;
        resultShownAt = millis();
      } else if (serialCommand.equalsIgnoreCase("rfidtest")) {
        byte atqa[2];
        byte atqaSize = sizeof(atqa);
        const MFRC522::StatusCode status = rfid.PICC_WakeupA(atqa, &atqaSize);

        Serial.print("RFID WakeupA: ");
        Serial.println(MFRC522::GetStatusCodeName(status));

        if (status == MFRC522::STATUS_OK && rfid.PICC_ReadCardSerial()) {
          const String uid = readCardUid();
          Serial.print("RFID_TEST,UID=");
          Serial.println(uid);
          showMessage("RFID TERDETEKSI", uid);
          rfid.PICC_HaltA();
          rfid.PCD_StopCrypto1();
        } else {
          Serial.println("Kartu belum merespons; ini bukan tes per-pin.");
          showMessage("KARTU TAK TERBACA", "Coba tempel dekat");
        }
        showingResult = true;
        resultShownAt = millis();
      }
      serialCommand = "";
    } else if (serialCommand.length() < 16) {
      serialCommand += input;
    }
  }

  const uint32_t now = millis();
  if (now - lastStatusLogTime >= 1000) {
    lastStatusLogTime = now;
    Serial.println("Scanning kartu RFID...");
  }

  if (rfid.PICC_IsNewCardPresent() && rfid.PICC_ReadCardSerial()) {
    const String uid = readCardUid();
    const uint32_t scanTime = millis();

    if (uid != lastUid || scanTime - lastScanTime >= SAME_CARD_COOLDOWN_MS) {
      lastUid = uid;
      lastScanTime = scanTime;

      tone(BUZZER_PIN, 2000, 120);
      Serial.print("ABSEN,");
      Serial.println(uid);

      showMessage("MENGIRIM ABSEN", uid);
      const String status = sendAttendance(uid);
      showAttendanceResult(status, uid);
      showingResult = true;
      resultShownAt = millis();
    }

    rfid.PICC_HaltA();
    rfid.PCD_StopCrypto1();
  }

  if (showingResult && millis() - resultShownAt >= 1200) {
    showingResult = false;
    showMessage("Scan kartu RFID", "Dekatkan kartu");
  }
}
