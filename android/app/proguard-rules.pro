# Keep Dosemark WebView classes if ProGuard is enabled later
-keepclassmembers class * {
    @android.webkit.JavascriptInterface <methods>;
}
