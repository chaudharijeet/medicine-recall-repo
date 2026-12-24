# Dosemark Android App

Android Studio project wrapping **Dosemark** in a native Android WebView with:
- **Built-in Offline Mode** (`assets/Dosemark.html` served via `WebViewAssetLoader`) — works 100% locally on your phone with no PC or internet required
- Native **Camera & Gallery** picker for **Scan packet**
- Pull-to-refresh, Android back button navigation, PDF download support, and app shortcuts (**Medicines**, **Purchases**, **Alerts**)
- Built-in **Source Settings** (bottom-left gear button) to switch between:
  - **Offline on Phone (Built-in)** — default standalone mode
  - **Emulator Local (Docker)**: `http://10.0.2.2:3000/` (connects to `.\bin\start.ps1` on your PC)
  - **Physical Phone on Wi-Fi**: `http://<YOUR_PC_WIFI_IP>:3000/` (start Docker on Windows with `$env:BIND_ADDRESS="0.0.0.0"; .\bin\start.ps1` and allow TCP port `3000` in Windows Firewall)
  - **Live Demo (GitHub Pages)**: `https://chaudharijeet.github.io/Dosemark/`

## Open in Android Studio

1. Open **Android Studio** -> **Open** -> select the `android/` folder inside this repository.
2. Wait for Gradle sync to finish.
3. Click **Run** (`Shift+F10`) on an Android Emulator or USB-connected Android phone.
4. To build an installable APK: **Build** -> **Build Bundle(s) / APK(s)** -> **Build APK(s)**.

## Notes

- **Debug vs Release network security:** `src/debug/res/xml/network_security_config.xml` allows HTTP to any LAN IP (`192.168.x.x`) for local Wi-Fi testing. Release builds (`src/main/res/xml/network_security_config.xml`) enforce HTTPS for public domains while still allowing `10.0.2.2`, `localhost`, and `127.0.0.1`.
