/*
 * AeroNova ESP32-S3 firmware.
 * Libraries: DHT sensor library by Adafruit, Adafruit Unified Sensor,
 * Adafruit GFX, Adafruit SSD1306, and ArduinoJson 7.
 * Use a voltage divider on the HC-SR04 echo pin before connecting it to the ESP32-S3.
 */

#include <Arduino.h>
#include <ArduinoJson.h>
#include <DHT.h>
#include <HTTPClient.h>
#include <Preferences.h>
#include <WiFi.h>
#include <Wire.h>
#include <Adafruit_GFX.h>
#include <Adafruit_SSD1306.h>

const char *WIFI_SSID = "YOUR_WIFI_SSID";
const char *WIFI_PASSWORD = "YOUR_WIFI_PASSWORD";
const char *API_BASE_URL = "http://10.54.226.204:8000/api";
const char *DEVICE_API_KEY = "anv_iAFk3yQZ373gc2UG04Oi7ToRmbtNz5JV";

constexpr uint8_t DHT_PIN = 4;
constexpr uint8_t DHT_TYPE = DHT11;
constexpr uint8_t TRIG_PIN = 5;
constexpr uint8_t ECHO_PIN = 6;
constexpr uint8_t GAS_PIN = 10;
constexpr uint8_t RELAY_PIN_1 = 7;
constexpr uint8_t RELAY_PIN_2 = 15;
constexpr uint8_t OLED_SDA_PIN = 8;
constexpr uint8_t OLED_SCL_PIN = 9;
constexpr uint8_t OLED_ADDRESS = 0x3C;
constexpr int OLED_WIDTH = 128;
constexpr int OLED_HEIGHT = 64;
constexpr long DISTANCE_ON_THRESHOLD_CM = 2;
constexpr int GAS_ON_THRESHOLD = 1500;
constexpr long DISTANCE_NO_ECHO_CM = 400;
constexpr bool RELAY_ACTIVE_HIGH = true;
constexpr unsigned long SAMPLE_INTERVAL_MS = 1500;

DHT dht(DHT_PIN, DHT_TYPE);
Adafruit_SSD1306 display(OLED_WIDTH, OLED_HEIGHT, &Wire, -1);
Preferences schedulePreferences;
bool relayStatus = false;
bool oledReady = false;
bool scheduleStorageReady = false;
bool scheduleAckPending = false;
String schedulesCompact;
unsigned long lastSampleAt = 0;

void setRelay(bool enabled)
{
    relayStatus = enabled;
    const uint8_t activeLevel = RELAY_ACTIVE_HIGH ? HIGH : LOW;
    const uint8_t inactiveLevel = RELAY_ACTIVE_HIGH ? LOW : HIGH;

    digitalWrite(RELAY_PIN_1, enabled ? activeLevel : inactiveLevel);
    digitalWrite(RELAY_PIN_2, enabled ? activeLevel : inactiveLevel);
}

bool connectToWifi()
{
    if (WiFi.status() == WL_CONNECTED) {
        return true;
    }

    WiFi.mode(WIFI_STA);
    WiFi.begin(WIFI_SSID, WIFI_PASSWORD);

    Serial.print("Connecting to Wi-Fi");
    const unsigned long startedAt = millis();

    while (WiFi.status() != WL_CONNECTED && millis() - startedAt < 10000) {
        delay(250);
        Serial.print('.');
    }

    Serial.println();

    if (WiFi.status() != WL_CONNECTED) {
        Serial.println("Wi-Fi connection failed.");
        return false;
    }

    Serial.print("Connected. IP: ");
    Serial.println(WiFi.localIP());
    return true;
}

long readDistanceCm()
{
    digitalWrite(TRIG_PIN, LOW);
    delayMicroseconds(2);
    digitalWrite(TRIG_PIN, HIGH);
    delayMicroseconds(10);
    digitalWrite(TRIG_PIN, LOW);

    const unsigned long duration = pulseIn(ECHO_PIN, HIGH, 30000);

    if (duration == 0) {
        return DISTANCE_NO_ECHO_CM;
    }

    return lroundf(duration * 0.0343f / 2.0f);
}

bool isValidScheduleCompact(const String &compact)
{
    if (compact.length() == 0) {
        return true;
    }

    int entryStart = 0;

    while (entryStart < compact.length()) {
        const int separator = compact.indexOf(';', entryStart);
        const int entryEnd = separator < 0 ? compact.length() : separator;

        if (entryEnd == entryStart || entryEnd == compact.length() - 1) {
            return false;
        }

        const String entry = compact.substring(entryStart, entryEnd);
        const int firstPipe = entry.indexOf('|');
        const int secondPipe = entry.indexOf('|', firstPipe + 1);

        if (firstPipe != 1 || secondPipe != 7 || entry.indexOf('|', secondPipe + 1) >= 0) {
            return false;
        }

        if (entry[0] != '0' && entry[0] != '1') {
            return false;
        }

        const String time = entry.substring(firstPipe + 1, secondPipe);
        if (time.length() != 5 || time[2] != ':'
            || time[0] < '0' || time[0] > '9'
            || time[1] < '0' || time[1] > '9'
            || time[3] < '0' || time[3] > '9'
            || time[4] < '0' || time[4] > '9') {
            return false;
        }

        const int hour = (time[0] - '0') * 10 + (time[1] - '0');
        const int minute = (time[3] - '0') * 10 + (time[4] - '0');
        const String action = entry.substring(secondPipe + 1);

        if (hour > 23 || minute > 59 || (action != "ON" && action != "OFF")) {
            return false;
        }

        entryStart = entryEnd + 1;
    }

    return true;
}

bool loadSchedulesFromFlash()
{
    if (!schedulePreferences.begin("aeronova", true)) {
        Serial.println("Could not open ESP32 schedule storage.");
        return false;
    }

    schedulesCompact = schedulePreferences.getString("schedules", "");
    schedulePreferences.end();

    if (!isValidScheduleCompact(schedulesCompact)) {
        Serial.println("Invalid schedule data found in ESP32 flash.");
        return false;
    }

    return true;
}

bool storeSchedulesInFlash(const String &compact)
{
    if (!isValidScheduleCompact(compact)) {
        Serial.println("Refusing to store an invalid ESP32 schedule command.");
        return false;
    }

    if (!schedulePreferences.begin("aeronova", false)) {
        Serial.println("Could not open ESP32 schedule storage for writing.");
        return false;
    }

    schedulePreferences.putString("schedules", compact);
    const String storedCompact = schedulePreferences.getString("schedules", "");
    schedulePreferences.end();

    if (storedCompact != compact) {
        Serial.println("ESP32 schedule flash verification failed.");
        return false;
    }

    schedulesCompact = compact;
    scheduleStorageReady = true;
    return true;
}

bool readScheduleCommand()
{
    HTTPClient http;
    const String url = String(API_BASE_URL) + "/schedule";

    if (!http.begin(url)) {
        Serial.println("Could not initialize the schedule command request.");
        return false;
    }

    http.setTimeout(3000);
    http.addHeader("Accept", "application/json");
    http.addHeader("X-API-KEY", DEVICE_API_KEY);

    const int responseCode = http.GET();

    if (responseCode < 200 || responseCode >= 300) {
        Serial.printf("Schedule command request failed: HTTP %d\n", responseCode);
        http.end();
        return false;
    }

    const String responseBody = http.getString();
    http.end();

    JsonDocument document;
    const DeserializationError error = deserializeJson(document, responseBody);

    if (error || !document["has_command"].is<bool>() || !document["compact"].is<const char *>()) {
        Serial.println("Invalid schedule command response.");
        return false;
    }

    if (!document["has_command"].as<bool>()) {
        return true;
    }

    const String compact = document["compact"].as<String>();
    if (!isValidScheduleCompact(compact)) {
        Serial.println("Server returned an invalid schedule command.");
        return false;
    }

    if (compact != schedulesCompact || !scheduleStorageReady) {
        if (!storeSchedulesInFlash(compact)) {
            return false;
        }
    }

    scheduleAckPending = true;
    return true;
}

bool postSensorReading(float temperature, float humidity, long distance, int gasLevel, bool &serverFanStatus)
{
    HTTPClient http;
    const String url = String(API_BASE_URL) + "/sensor-data";

    if (!http.begin(url)) {
        Serial.println("Could not initialize the sensor upload request.");
        return false;
    }

    http.setTimeout(3000);
    http.addHeader("Accept", "application/json");
    http.addHeader("Content-Type", "application/json");
    http.addHeader("X-API-KEY", DEVICE_API_KEY);

    JsonDocument payload;
    payload["api_key"] = DEVICE_API_KEY;
    payload["suhu"] = temperature;
    payload["kelembapan"] = humidity;
    payload["jarak_pandang"] = distance;
    payload["kadar_asap"] = gasLevel;
    payload["status_kipas"] = relayStatus ? 1 : 0;
    if (scheduleStorageReady) {
        payload["schedules"] = schedulesCompact;
    }
    if (scheduleAckPending) {
        payload["sched_ack"] = 1;
    }

    String requestBody;
    serializeJson(payload, requestBody);

    const int responseCode = http.POST(requestBody);

    if (responseCode < 200 || responseCode >= 300) {
        Serial.printf("Sensor upload failed: HTTP %d\n", responseCode);
        http.end();
        return false;
    }

    const String responseBody = http.getString();
    http.end();

    JsonDocument response;
    const DeserializationError error = deserializeJson(response, responseBody);

    if (error || !response["status_kipas"].is<bool>()) {
        Serial.println("Sensor upload returned an invalid fan command.");
        return false;
    }

    serverFanStatus = response["status_kipas"].as<bool>();
    Serial.println("Sensor reading uploaded.");
    scheduleAckPending = false;
    return true;
}

bool readRelayOverride(bool &hasOverride, bool &targetStatus)
{
    HTTPClient http;
    const String url = String(API_BASE_URL) + "/relay/command";

    if (!http.begin(url)) {
        Serial.println("Could not initialize the relay command request.");
        return false;
    }

    http.setTimeout(3000);
    http.addHeader("Accept", "text/plain");
    http.addHeader("X-API-KEY", DEVICE_API_KEY);

    const int responseCode = http.GET();

    if (responseCode < 200 || responseCode >= 300) {
        Serial.printf("Relay command request failed: HTTP %d\n", responseCode);
        http.end();
        return false;
    }

    String command = http.getString();
    http.end();
    command.trim();
    command.toUpperCase();

    if (command == "AUTO") {
        hasOverride = false;
        return true;
    }

    if (command != "ON" && command != "OFF") {
        Serial.printf("Invalid relay command response: %s\n", command.c_str());
        return false;
    }

    hasOverride = true;
    targetStatus = command == "ON";
    return true;
}

void renderOled(float temperature, float humidity, long distance, int gasLevel, bool webOverride, bool commandAvailable)
{
    if (!oledReady) {
        return;
    }

    display.clearDisplay();
    display.setTextColor(SSD1306_WHITE);
    display.setTextSize(1);
    display.setCursor(0, 0);
    display.println("AeroNova ESP32-S3");
    display.printf("Suhu: %.1f C  RH: %.1f%%\n", temperature, humidity);
    display.printf("Jarak: %ld cm\n", distance);
    display.printf("Gas MQ-2: %d\n", gasLevel);
    display.printf("Relay 7/15: %s\n", relayStatus ? "ON" : "OFF");

    if (!commandAvailable) {
        display.println("Mode: AUTO (API error)");
    } else {
        display.printf("Mode: %s\n", webOverride ? "WEB" : "AUTO");
    }

    if (WiFi.status() != WL_CONNECTED) {
        display.println("Wi-Fi: terputus");
    }

    display.display();
}

void setup()
{
    Serial.begin(115200);
    scheduleStorageReady = loadSchedulesFromFlash();

    pinMode(TRIG_PIN, OUTPUT);
    pinMode(ECHO_PIN, INPUT);
    pinMode(GAS_PIN, INPUT);
    pinMode(RELAY_PIN_1, OUTPUT);
    pinMode(RELAY_PIN_2, OUTPUT);
    analogReadResolution(12);
    setRelay(false);

    dht.begin();
    Wire.begin(OLED_SDA_PIN, OLED_SCL_PIN);
    oledReady = display.begin(SSD1306_SWITCHCAPVCC, OLED_ADDRESS);

    if (oledReady) {
        display.clearDisplay();
        display.setTextColor(SSD1306_WHITE);
        display.setTextSize(1);
        display.setCursor(0, 0);
        display.println("AeroNova");
        display.println("Memulai...");
        display.display();
    } else {
        Serial.println("OLED initialization failed; check I2C wiring/address.");
    }

    connectToWifi();
    lastSampleAt = millis() - SAMPLE_INTERVAL_MS;
}

void loop()
{
    if (millis() - lastSampleAt < SAMPLE_INTERVAL_MS) {
        delay(10);
        return;
    }

    lastSampleAt = millis();

    const float temperature = dht.readTemperature();
    const float humidity = dht.readHumidity();
    const long distance = readDistanceCm();
    const int gasLevel = analogRead(GAS_PIN);

    if (isnan(temperature) || isnan(humidity)) {
        Serial.println("DHT11 reading invalid; sensor upload skipped.");
        return;
    }

    if (WiFi.status() != WL_CONNECTED) {
        connectToWifi();
    }

    if (WiFi.status() == WL_CONNECTED) {
        if (!readScheduleCommand()) {
            Serial.println("Schedule synchronization failed; keeping the ESP32 flash copy.");
        }

        bool serverFanStatus = relayStatus;
        const bool sensorUploadSucceeded = postSensorReading(
            temperature,
            humidity,
            distance,
            gasLevel,
            serverFanStatus
        );

        if (sensorUploadSucceeded) {
            setRelay(serverFanStatus);
        }

        bool hasOverride = false;
        bool targetStatus = false;
        const bool commandAvailable = readRelayOverride(hasOverride, targetStatus);

        if (commandAvailable && hasOverride) {
            setRelay(targetStatus);
        } else if (!sensorUploadSucceeded) {
            const bool automaticStatus =
                distance <= DISTANCE_ON_THRESHOLD_CM || gasLevel > GAS_ON_THRESHOLD;
            setRelay(automaticStatus);
        }

        renderOled(temperature, humidity, distance, gasLevel, hasOverride, commandAvailable);
    } else {
        Serial.println("No Wi-Fi connection; applying automatic relay control.");
        const bool automaticStatus =
            distance <= DISTANCE_ON_THRESHOLD_CM || gasLevel > GAS_ON_THRESHOLD;
        setRelay(automaticStatus);
        renderOled(temperature, humidity, distance, gasLevel, false, false);
    }
}
