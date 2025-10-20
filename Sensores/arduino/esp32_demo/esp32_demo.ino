#include <WiFi.h>
#include <HTTPClient.h>

// Configura tu red WiFi
const char* ssid = "Wokwi-GUEST";   // o tu WiFi real
const char* password = "";

// URL de tu API Laravel
const char* serverName = "http://10.118.66.152:8000/api/sensores/heartbeat";

// Pines del sensor ultrasónico (solo UNO activo)
#define TRIG1 5     // D5 → pin GPIO5 (salida TRIG)
#define ECHO1 18    // D18 → pin GPIO18 (entrada ECHO)

/*
// Sensores adicionales (comentados)
#define TRIG2 17
#define ECHO2 16
#define TRIG3 4
#define ECHO3 2
*/

float medirDistancia(int trig, int echo) {
  digitalWrite(trig, LOW);
  delayMicroseconds(2);
  digitalWrite(trig, HIGH);
  delayMicroseconds(10);
  digitalWrite(trig, LOW);
  long duration = pulseIn(echo, HIGH, 30000); // 30ms timeout
  float distance = duration * 0.0343 / 2.0;
  return distance;
}

void enviarSensor(const char* sensorId, float distancia, const char* ubicacion) {
  if (WiFi.status() == WL_CONNECTED) {
    HTTPClient http;
    http.begin(serverName);
    http.addHeader("Content-Type", "application/json");

    String json = "{\"sensor_id\":\"" + String(sensorId) + "\","
                  "\"distancia\":" + String(distancia, 2) + ","
                  "\"ubicacion\":\"" + String(ubicacion) + "\","
                  "\"estado\":\"activo\"}";

    int httpResponseCode = http.POST(json);

    if (httpResponseCode == 200 || httpResponseCode == 201) {
      Serial.printf("✅ Enviado correctamente. Código HTTP: %d\n", httpResponseCode);
    } else if (httpResponseCode == 404) {
      Serial.println("❌ Endpoint no encontrado (404)");
    } else if (httpResponseCode > 0) {
      Serial.printf("⚠️ Error HTTP %d\n", httpResponseCode);
    } else {
      Serial.println("❌ Error de conexión o timeout");
    }

    http.end();
  }
}

void setup() {
  Serial.begin(115200);

  // Configura pines del único sensor activo
  pinMode(TRIG1, OUTPUT);
  pinMode(ECHO1, INPUT);

  /*
  // Pines de sensores inactivos (comentados)
  pinMode(TRIG2, OUTPUT);
  pinMode(ECHO2, INPUT);
  pinMode(TRIG3, OUTPUT);
  pinMode(ECHO3, INPUT);
  */

  // Conexión WiFi
  WiFi.begin(ssid, password);
  Serial.print("Conectando a WiFi");
  while (WiFi.status() != WL_CONNECTED) {
    delay(500);
    Serial.print(".");
  }
  Serial.println("\n✅ WiFi conectado!");
}

void loop() {
  float d1 = medirDistancia(TRIG1, ECHO1);
  Serial.printf("Distancia: %.2f cm\n", d1);

  enviarSensor("esp32-1-01", d1, "Parqueo Norte - S1");

  delay(2000); // cada 2 segundos
}
