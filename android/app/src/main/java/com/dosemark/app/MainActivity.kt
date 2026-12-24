package com.dosemark.app

import android.Manifest
import android.annotation.SuppressLint
import android.app.DownloadManager
import android.content.Intent
import android.content.pm.PackageManager
import android.graphics.Bitmap
import android.net.Uri
import android.os.Bundle
import android.os.Environment
import android.provider.MediaStore
import android.view.View
import android.webkit.CookieManager
import android.webkit.URLUtil
import android.webkit.ValueCallback
import android.webkit.WebChromeClient
import android.webkit.WebResourceError
import android.webkit.WebResourceRequest
import android.webkit.WebResourceResponse
import android.webkit.WebSettings
import android.webkit.WebView
import android.webkit.WebViewClient
import android.widget.Toast
import androidx.activity.OnBackPressedCallback
import androidx.activity.result.contract.ActivityResultContracts
import androidx.appcompat.app.AppCompatActivity
import androidx.core.content.ContextCompat
import androidx.core.content.FileProvider
import androidx.webkit.WebViewAssetLoader
import com.dosemark.app.databinding.ActivityMainBinding
import com.dosemark.app.databinding.DialogServerSettingsBinding
import com.google.android.material.dialog.MaterialAlertDialogBuilder
import java.io.File

class MainActivity : AppCompatActivity() {

    companion object {
        private const val PREFS_NAME = "dosemark_prefs"
        private const val KEY_SERVER_URL = "server_url"
        private const val URL_OFFLINE = "https://appassets.androidplatform.net/assets/Dosemark.html"
        private const val URL_LIVE_DEMO = "https://chaudharijeet.github.io/Dosemark/"
        private const val URL_EMULATOR_LOCAL = "http://10.0.2.2:3000/"
    }

    private lateinit var binding: ActivityMainBinding
    private lateinit var assetLoader: WebViewAssetLoader
    private var filePathCallback: ValueCallback<Array<Uri>>? = null
    private var pendingCameraUri: Uri? = null
    private var pendingCameraFile: File? = null

    private val fileChooserLauncher =
        registerForActivityResult(ActivityResultContracts.StartActivityForResult()) { result ->
            val callback = filePathCallback ?: return@registerForActivityResult
            filePathCallback = null

            val results: Array<Uri>? = when {
                result.resultCode != RESULT_OK -> null
                result.data?.clipData != null -> {
                    val clip = result.data!!.clipData!!
                    Array(clip.itemCount) { i -> clip.getItemAt(i).uri }
                }
                result.data?.data != null -> arrayOf(result.data!!.data!!)
                pendingCameraUri != null && (pendingCameraFile?.length() ?: 0L) > 0L -> arrayOf(pendingCameraUri!!)
                else -> null
            }
            if (results == null || results.firstOrNull() != pendingCameraUri) {
                pendingCameraFile?.delete()
            }
            pendingCameraUri = null
            pendingCameraFile = null
            callback.onReceiveValue(results)
        }

    private val cameraPermissionLauncher =
        registerForActivityResult(ActivityResultContracts.RequestPermission()) { granted ->
            launchFileChooser(includeCamera = granted)
        }

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        wipeCameraCache()
        binding = ActivityMainBinding.inflate(layoutInflater)
        setContentView(binding.root)

        assetLoader = WebViewAssetLoader.Builder()
            .addPathHandler("/assets/", WebViewAssetLoader.AssetsPathHandler(this))
            .build()

        setupWebView()
        setupControls()
        setupBackNavigation()

        val targetUrl = resolveInitialUrl(intent)
        loadDosemark(targetUrl)
    }

    override fun onDestroy() {
        wipeCameraCache()
        super.onDestroy()
    }

    override fun onNewIntent(intent: Intent) {
        super.onNewIntent(intent)
        val shortcutPage = intent.data?.getQueryParameter("page")
        if (!shortcutPage.isNullOrBlank()) {
            loadDosemark(buildPageUrl(getSavedServerUrl(), shortcutPage))
        }
    }

    @SuppressLint("SetJavaScriptEnabled")
    private fun setupWebView() {
        val cookieManager = CookieManager.getInstance()
        cookieManager.setAcceptCookie(true)
        cookieManager.setAcceptThirdPartyCookies(binding.webView, true)

        binding.webView.settings.apply {
            javaScriptEnabled = true
            domStorageEnabled = true
            allowFileAccess = false
            allowContentAccess = true
            loadWithOverviewMode = true
            useWideViewPort = true
            mixedContentMode = WebSettings.MIXED_CONTENT_NEVER_ALLOW
            mediaPlaybackRequiresUserGesture = false
        }

        binding.webView.setDownloadListener { url, userAgent, contentDisposition, mimeType, _ ->
            if (url.startsWith("http://") || url.startsWith("https://")) {
                try {
                    val fileName = URLUtil.guessFileName(url, contentDisposition, mimeType)
                    val request = DownloadManager.Request(Uri.parse(url)).apply {
                        setMimeType(mimeType)
                        addRequestHeader("User-Agent", userAgent)
                        setNotificationVisibility(DownloadManager.Request.VISIBILITY_VISIBLE_NOTIFY_COMPLETED)
                        setDestinationInExternalPublicDir(Environment.DIRECTORY_DOWNLOADS, fileName)
                    }
                    val dm = getSystemService(DOWNLOAD_SERVICE) as DownloadManager
                    dm.enqueue(request)
                    Toast.makeText(this, "Downloading $fileName", Toast.LENGTH_SHORT).show()
                } catch (_: Exception) {
                    startActivity(Intent(Intent.ACTION_VIEW, Uri.parse(url)))
                }
            }
        }

        binding.webView.webViewClient = object : WebViewClient() {
            override fun shouldInterceptRequest(
                view: WebView?,
                request: WebResourceRequest
            ): WebResourceResponse? {
                return assetLoader.shouldInterceptRequest(request.url)
            }

            override fun onPageStarted(view: WebView?, url: String?, favicon: Bitmap?) {
                binding.errorView.visibility = View.GONE
                binding.progressBar.visibility = View.VISIBLE
            }

            override fun onPageFinished(view: WebView?, url: String?) {
                binding.progressBar.visibility = View.GONE
                binding.swipeRefresh.isRefreshing = false
                CookieManager.getInstance().flush()
            }

            override fun onReceivedError(
                view: WebView?,
                request: WebResourceRequest?,
                error: WebResourceError?
            ) {
                if (request?.isForMainFrame == true) {
                    binding.swipeRefresh.isRefreshing = false
                    binding.progressBar.visibility = View.GONE
                    binding.errorDetail.text =
                        "${getSavedServerUrl()}\n(${error?.description ?: "Connection failed"})"
                    binding.errorView.visibility = View.VISIBLE
                }
            }

            override fun shouldOverrideUrlLoading(
                view: WebView?,
                request: WebResourceRequest?
            ): Boolean {
                val targetUri = request?.url ?: return false
                val baseUri = Uri.parse(getSavedServerUrl())
                if (sameOrigin(targetUri, baseUri)) {
                    return false
                }
                startActivity(Intent(Intent.ACTION_VIEW, targetUri))
                return true
            }
        }

        binding.webView.webChromeClient = object : WebChromeClient() {
            override fun onProgressChanged(view: WebView?, newProgress: Int) {
                binding.progressBar.progress = newProgress
                if (newProgress >= 100) {
                    binding.progressBar.visibility = View.GONE
                }
            }

            override fun onShowFileChooser(
                webView: WebView?,
                filePathCallback: ValueCallback<Array<Uri>>?,
                fileChooserParams: FileChooserParams?
            ): Boolean {
                this@MainActivity.filePathCallback?.onReceiveValue(null)
                this@MainActivity.filePathCallback = filePathCallback

                val hasCamera = ContextCompat.checkSelfPermission(
                    this@MainActivity,
                    Manifest.permission.CAMERA
                ) == PackageManager.PERMISSION_GRANTED

                if (!hasCamera) {
                    cameraPermissionLauncher.launch(Manifest.permission.CAMERA)
                } else {
                    launchFileChooser(includeCamera = true)
                }
                return true
            }
        }

        binding.webView.setOnScrollChangeListener { _, _, scrollY, _, _ ->
            binding.swipeRefresh.isEnabled = scrollY == 0
        }
    }

    private fun launchFileChooser(includeCamera: Boolean) {
        val cameraDir = File(cacheDir, "camera").apply { mkdirs() }
        wipeCameraCache()

        val galleryIntent = Intent(Intent.ACTION_GET_CONTENT).apply {
            addCategory(Intent.CATEGORY_OPENABLE)
            type = "image/*"
        }

        val chooser = Intent(Intent.ACTION_CHOOSER).apply {
            putExtra(Intent.EXTRA_INTENT, galleryIntent)
            putExtra(Intent.EXTRA_TITLE, "Scan or pick medicine label")
        }

        pendingCameraUri = null
        pendingCameraFile = null
        if (includeCamera) {
            val photoFile = File(cameraDir, "label_${System.currentTimeMillis()}.jpg")
            val photoUri = FileProvider.getUriForFile(
                this,
                "${packageName}.fileprovider",
                photoFile
            )
            pendingCameraFile = photoFile
            pendingCameraUri = photoUri

            val cameraIntent = Intent(MediaStore.ACTION_IMAGE_CAPTURE).apply {
                putExtra(MediaStore.EXTRA_OUTPUT, photoUri)
                addFlags(Intent.FLAG_GRANT_WRITE_URI_PERMISSION)
            }
            chooser.putExtra(Intent.EXTRA_INITIAL_INTENTS, arrayOf(cameraIntent))
        }

        try {
            fileChooserLauncher.launch(chooser)
        } catch (_: Exception) {
            pendingCameraFile?.delete()
            pendingCameraFile = null
            pendingCameraUri = null
            filePathCallback?.onReceiveValue(null)
            filePathCallback = null
        }
    }

    private fun wipeCameraCache() {
        File(cacheDir, "camera").listFiles()?.forEach { file ->
            if (file.isFile) {
                file.delete()
            }
        }
    }

    private fun sameOrigin(a: Uri, b: Uri): Boolean {
        val schemeA = a.scheme?.lowercase() ?: return false
        val schemeB = b.scheme?.lowercase() ?: return false
        val hostA = a.host?.lowercase() ?: return false
        val hostB = b.host?.lowercase() ?: return false
        return schemeA == schemeB && hostA == hostB && effectivePort(a, schemeA) == effectivePort(b, schemeB)
    }

    private fun effectivePort(uri: Uri, scheme: String): Int {
        if (uri.port != -1) return uri.port
        return when (scheme) {
            "https" -> 443
            "http" -> 80
            else -> -1
        }
    }

    private fun setupControls() {
        binding.swipeRefresh.setColorSchemeResources(R.color.dosemark_primary)
        binding.swipeRefresh.setDistanceToTriggerSync(220)
        binding.swipeRefresh.setOnRefreshListener {
            binding.webView.reload()
        }

        binding.btnRetry.setOnClickListener {
            loadDosemark(getSavedServerUrl())
        }

        binding.btnUseLiveDemo.setOnClickListener {
            saveServerUrl(URL_OFFLINE)
            loadDosemark(URL_OFFLINE)
        }

        binding.btnErrorSettings.setOnClickListener {
            showServerSettingsDialog()
        }

        binding.btnServerSettings.setOnClickListener {
            showServerSettingsDialog()
        }
    }

    private fun setupBackNavigation() {
        onBackPressedDispatcher.addCallback(this, object : OnBackPressedCallback(true) {
            override fun handleOnBackPressed() {
                if (binding.webView.canGoBack()) {
                    binding.webView.goBack()
                } else {
                    isEnabled = false
                    onBackPressedDispatcher.onBackPressed()
                }
            }
        })
    }

    private fun showServerSettingsDialog() {
        val dialogBinding = DialogServerSettingsBinding.inflate(layoutInflater)
        dialogBinding.inputServerUrl.setText(getSavedServerUrl())

        dialogBinding.btnPresetOffline.setOnClickListener {
            dialogBinding.inputServerUrl.setText(URL_OFFLINE)
        }
        dialogBinding.btnPresetEmulator.setOnClickListener {
            dialogBinding.inputServerUrl.setText(URL_EMULATOR_LOCAL)
        }
        dialogBinding.btnPresetLive.setOnClickListener {
            dialogBinding.inputServerUrl.setText(URL_LIVE_DEMO)
        }

        MaterialAlertDialogBuilder(this)
            .setTitle(R.string.server_settings_title)
            .setView(dialogBinding.root)
            .setNegativeButton(android.R.string.cancel, null)
            .setPositiveButton("Open") { _, _ ->
                val raw = dialogBinding.inputServerUrl.text?.toString()?.trim().orEmpty()
                val normalized = normalizeUrl(raw)
                saveServerUrl(normalized)
                loadDosemark(normalized)
            }
            .show()
    }

    private fun resolveInitialUrl(intent: Intent?): String {
        val base = getSavedServerUrl()
        val page = intent?.data?.getQueryParameter("page")
        return if (!page.isNullOrBlank()) buildPageUrl(base, page) else base
    }

    private fun buildPageUrl(base: String, page: String): String {
        if (page == "home") return base
        val sep = if (base.contains("?")) "&" else "?"
        return "${base}${sep}page=$page"
    }

    private fun normalizeUrl(url: String): String {
        if (url.isBlank()) return URL_OFFLINE
        val withScheme = if (url.startsWith("http://") || url.startsWith("https://")) {
            url
        } else {
            "http://$url"
        }
        if (withScheme.endsWith(".html", ignoreCase = true)) {
            return withScheme
        }
        return if (withScheme.endsWith("/")) withScheme else "$withScheme/"
    }

    private fun getSavedServerUrl(): String {
        val prefs = getSharedPreferences(PREFS_NAME, MODE_PRIVATE)
        return prefs.getString(KEY_SERVER_URL, URL_OFFLINE) ?: URL_OFFLINE
    }

    private fun saveServerUrl(url: String) {
        getSharedPreferences(PREFS_NAME, MODE_PRIVATE)
            .edit()
            .putString(KEY_SERVER_URL, url)
            .apply()
    }

    private fun loadDosemark(url: String) {
        binding.errorView.visibility = View.GONE
        binding.webView.loadUrl(url)
    }
}
