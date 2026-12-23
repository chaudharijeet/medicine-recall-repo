# Dosemark Android App

Android Studio project wrapping **Dosemark** in a native Android WebView with:
- Identical UI, packet marks, batch matching, and on-device Tesseract.js OCR
- Native **Camera & Gallery** picker for **Scan packet**
- Pull-to-refresh, Android back button navigation, and app shortcuts (**Medicines**, **Purchases**, **Alerts**)
- Built-in **Server Settings** (bottom-right gear button) to switch between:
  - **Live Demo (GitHub Pages)**: `https://chaudharijeet.github.io/Dosemark/` (works anywhere out of the box)
  - **Emulator Local (Docker)**: `http://10.0.2.2:3000/` (connects to `.\bin\start.ps1` on your Windows PC)
  - **Physical Phone on Wi-Fi**: `http://<YOUR_PC_WIFI_IP>:3000/` (start Docker on Windows with `$env:BIND_ADDRESS="0.0.0.0"; .\bin\start.ps1`)

## Open in Android Studio

1. Open **Android Studio** -> **Open** -> select `C:\Users\hetpa\.gemini\antigravity\scratch\medicine-recall-repo\android`.
2. Wait for Gradle sync to finish.
3. Click **Run** (`Shift+F10`) on an Android Emulator or USB-connected Android phone.
4. To build an installable APK: **Build** -> **Build Bundle(s) / APK(s)** -> **Build APK(s)**.

## Notes

- **Debug vs Release network security:** `src/debug/res/xml/network_security_config.xml` allows HTTP so you can test against `http://10.0.2.2:3000/` or a LAN IP during development. Release builds (`src/main/res/xml/network_security_config.xml`) enforce HTTPS only.
- **Gradle wrapper:** `gradlew` / `gradlew.bat` / `gradle-wrapper.jar` are not committed; Android Studio uses its bundled Gradle or generates the wrapper on first sync.

