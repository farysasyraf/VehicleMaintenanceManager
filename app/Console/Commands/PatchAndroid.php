<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

/**
 * NativePHP's Android WebView does not open a file picker for
 * <input type="file">, so photo, receipt and document uploads would do
 * nothing on the phone. This adds a standard Android picker to the
 * generated project. Safe to run repeatedly; re-run it after
 * `php artisan native:install --force`, which regenerates nativephp/android.
 */
class PatchAndroid extends Command
{
    protected $signature = 'app:patch-android';

    protected $description = 'Add file-upload support to the NativePHP Android WebView';

    private const MARKER = '// [garage-log] file chooser';

    public function handle(): int
    {
        $file = base_path('nativephp/android/app/src/main/java/com/nativephp/mobile/network/WebViewManager.kt');
        if (! is_file($file)) {
            $this->error('Android project not found. Run `php artisan native:install android` first.');

            return self::FAILURE;
        }

        $src = file_get_contents($file);
        if (str_contains($src, self::MARKER)) {
            $this->info('File picker already added.');

            return self::SUCCESS;
        }

        $fieldAnchor = "    private var fullscreenView: View? = null\n";
        $methodAnchor = '            override fun onConsoleMessage(consoleMessage: ConsoleMessage): Boolean {';
        if (! str_contains($src, $fieldAnchor) || ! str_contains($src, $methodAnchor)) {
            $this->error('WebViewManager.kt has changed in this NativePHP version; the patch needs updating.');

            return self::FAILURE;
        }

        $field = $fieldAnchor.'    '.self::MARKER." state\n    private var pendingFileCallback: ValueCallback<Array<Uri>>? = null\n";

        $method = <<<'KOTLIN'
            // [garage-log] file chooser: lets <input type="file"> open Android's picker.
            override fun onShowFileChooser(
                view: WebView,
                filePathCallback: ValueCallback<Array<Uri>>,
                fileChooserParams: FileChooserParams
            ): Boolean {
                val activity = context as? androidx.activity.ComponentActivity ?: return false
                pendingFileCallback?.onReceiveValue(null)
                pendingFileCallback = filePathCallback

                val accept = fileChooserParams.acceptTypes
                    .flatMap { it.split(',') }.map { it.trim() }.filter { it.contains('/') }
                val intent = Intent(Intent.ACTION_GET_CONTENT).apply {
                    addCategory(Intent.CATEGORY_OPENABLE)
                    type = if (accept.size == 1) accept[0] else "*/*"
                    if (accept.size > 1) putExtra(Intent.EXTRA_MIME_TYPES, accept.toTypedArray())
                    if (fileChooserParams.mode == FileChooserParams.MODE_OPEN_MULTIPLE) {
                        putExtra(Intent.EXTRA_ALLOW_MULTIPLE, true)
                    }
                }

                lateinit var launcher: androidx.activity.result.ActivityResultLauncher<Intent>
                launcher = activity.activityResultRegistry.register(
                    "garage-file-chooser-" + System.nanoTime(),
                    androidx.activity.result.contract.ActivityResultContracts.StartActivityForResult()
                ) { result ->
                    val data = result.data
                    val uris: Array<Uri>? = if (result.resultCode != Activity.RESULT_OK) null
                        else data?.clipData?.let { c -> Array(c.itemCount) { i -> c.getItemAt(i).uri } }
                            ?: data?.data?.let { arrayOf(it) }
                    pendingFileCallback?.onReceiveValue(uris)
                    pendingFileCallback = null
                    launcher.unregister()
                }

                return try {
                    launcher.launch(Intent.createChooser(intent, null))
                    true
                } catch (e: ActivityNotFoundException) {
                    pendingFileCallback = null
                    launcher.unregister()
                    false
                }
            }


KOTLIN;

        $src = str_replace($fieldAnchor, $field, $src);
        $src = str_replace($methodAnchor, $method.$methodAnchor, $src);
        file_put_contents($file, $src);

        $this->info('File picker added to the Android app.');

        return self::SUCCESS;
    }
}
