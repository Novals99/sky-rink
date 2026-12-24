<?php

namespace App\Libraries;

use CodeIgniter\Session\Exceptions\SessionException;
use CodeIgniter\Session\Handlers\FileHandler;

/**
 * Windows-safe FileHandler that avoids false negatives from PHP's is_writable()
 * on Windows directory ACLs when the directory is actually writable.
 */
class SafeFileHandler extends FileHandler
{
    public function open($path, $name): bool
    {
        if (! is_dir($path) && ! mkdir($path, 0700, true)) {
            throw SessionException::forInvalidSavePath($this->savePath);
        }

        if (! is_writable($path)) {
            $probe = rtrim($path, '/\\') . DIRECTORY_SEPARATOR . '.write_probe_' . uniqid('', true);
            $ok = @file_put_contents($probe, '1');
            if ($ok === false) {
                throw SessionException::forWriteProtectedSavePath($this->savePath);
            }
            @unlink($probe);
        }

        $this->savePath = $path;
        $this->filePath = $this->savePath . '/' . $name . ($this->matchIP ? md5($this->ipAddress) : '');

        return true;
    }
}
