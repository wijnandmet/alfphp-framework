<?php
namespace ALF;

class Upload {

    private string $tmpName;
    private string $name;
    private string $type;
    private int $size;
    private int $error;
    private int $quality = 85;

    private const MIME_EXTENSIONS = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/gif' => 'gif',
        'image/webp' => 'webp',
        'image/avif' => 'avif',
        'application/pdf' => 'pdf',
        'text/plain' => 'txt',
        'text/csv' => 'csv',
        'application/zip' => 'zip',
        'application/msword' => 'doc',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
        'application/vnd.ms-excel' => 'xls',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => 'xlsx',
    ];

    public function __construct(array $file) {
        $this->tmpName = $file['tmp_name'] ?? '';
        $this->name = $file['name'] ?? '';
        $this->type = $file['type'] ?? '';
        $this->size = (int) ($file['size'] ?? 0);
        $this->error = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
    }

    public function ok(): bool {
        return $this->error === UPLOAD_ERR_OK && $this->tmpName !== '' && is_uploaded_file($this->tmpName);
    }

    public function name(): string {
        return $this->name;
    }

    public function size(): int {
        return $this->size;
    }

    public function sizeKb(): int {
        return (int) ceil($this->size / 1024);
    }

    public function mime(): string {
        if ($this->tmpName !== '' && is_file($this->tmpName)) {
            $finfo = new \finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($this->tmpName);
            if ($mime !== false) {
                return $mime;
            }
        }
        return $this->type;
    }

    public function extension(): string {
        $mime = $this->mime();
        if (isset(self::MIME_EXTENSIONS[$mime])) {
            return self::MIME_EXTENSIONS[$mime];
        }
        return strtolower(pathinfo($this->name, PATHINFO_EXTENSION) ?: 'bin');
    }

    public function isImage(): bool {
        return str_starts_with($this->mime(), 'image/');
    }

    private const BLOCKED_EXTENSIONS = [
        'php', 'php3', 'php4', 'php5', 'php7', 'php8', 'phtml', 'phar',
        'cgi', 'pl', 'py', 'rb', 'sh', 'bash', 'htaccess', 'htpasswd',
    ];

    public function store(string $dir = 'uploads'): string {
        return $this->storeAs(bin2hex(random_bytes(16)) . '.' . $this->extension(), $dir);
    }

    public function storeAs(string $filename, string $dir = 'uploads'): string {
        if (!$this->ok()) {
            throw new \RuntimeException('Cannot store file: upload failed or no file was uploaded.');
        }

        $filename = $this->sanitizeFilename($filename);
        if (!str_contains($filename, '.')) {
            $filename .= '.' . $this->extension();
        }

        $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        if (in_array($extension, self::BLOCKED_EXTENSIONS, true)) {
            throw new \RuntimeException('Cannot store file with extension: ' . $extension);
        }

        $targetDir = $this->storageDir() . DIRECTORY_SEPARATOR . trim($dir, '/');
        if (!is_dir($targetDir)) {
            mkdir($targetDir, 0755, true);
        }

        $target = $targetDir . DIRECTORY_SEPARATOR . $filename;
        if (!move_uploaded_file($this->tmpName, $target)) {
            throw new \RuntimeException('Failed to move uploaded file.');
        }

        return 'storage/' . trim($dir, '/') . '/' . $filename;
    }

    public function resize(int $width, ?int $height = null): self {
        $this->requireGd();
        $img = $this->loadImage();
        $w = imagesx($img);
        $h = imagesy($img);

        if ($height === null) {
            $height = max(1, (int) round($h * ($width / $w)));
        }

        $ratio = min($width / $w, $height / $h);
        $nw = max(1, (int) round($w * $ratio));
        $nh = max(1, (int) round($h * $ratio));

        $dst = $this->createCanvas($nw, $nh);
        imagecopyresampled($dst, $img, 0, 0, 0, 0, $nw, $nh, $w, $h);
        imagedestroy($img);
        $this->saveImage($dst);
        return $this;
    }

    public function crop(int $x, int $y, int $width, int $height): self {
        $this->requireGd();
        $img = $this->loadImage();
        $cropped = imagecrop($img, ['x' => $x, 'y' => $y, 'width' => $width, 'height' => $height]);
        imagedestroy($img);
        if ($cropped === false) {
            throw new \RuntimeException('Crop failed.');
        }
        $this->saveImage($cropped);
        return $this;
    }

    public function minify(int $quality = 85): self {
        $this->requireGd();
        $this->quality = max(0, min(100, $quality));
        $img = $this->loadImage();
        $this->saveImage($img);
        return $this;
    }

    private function requireGd(): void {
        if (!extension_loaded('gd')) {
            throw new \RuntimeException('Image manipulation requires the GD extension (enable extension=gd in php.ini).');
        }
    }

    private function loadImage(): \GdImage {
        if (!$this->isImage() || $this->tmpName === '' || !is_file($this->tmpName)) {
            throw new \RuntimeException('File is not a supported image.');
        }
        $mime = $this->mime();
        $img = match ($mime) {
            'image/jpeg' => @imagecreatefromjpeg($this->tmpName),
            'image/png' => @imagecreatefrompng($this->tmpName),
            'image/gif' => @imagecreatefromgif($this->tmpName),
            'image/webp' => @imagecreatefromwebp($this->tmpName),
            default => false,
        };
        if ($img === false) {
            throw new \RuntimeException('Could not load image for manipulation.');
        }
        return $img;
    }

    private function createCanvas(int $width, int $height): \GdImage {
        $canvas = imagecreatetruecolor($width, $height);
        imagealphablending($canvas, false);
        imagesavealpha($canvas, true);
        return $canvas;
    }

    private function saveImage(\GdImage $img): void {
        $mime = $this->mime();
        $ok = match ($mime) {
            'image/jpeg' => imagejpeg($img, $this->tmpName, $this->quality),
            'image/png' => imagepng($img, $this->tmpName, (int) round((100 - $this->quality) / 10)),
            'image/gif' => imagegif($img, $this->tmpName),
            'image/webp' => imagewebp($img, $this->tmpName, $this->quality),
            default => false,
        };
        imagedestroy($img);
        if (!$ok) {
            throw new \RuntimeException('Could not save manipulated image.');
        }
    }

    private function sanitizeFilename(string $filename): string {
        $filename = basename(str_replace('\\', '/', $filename));
        $filename = preg_replace('/[^\w.\- ]+/', '', $filename) ?? $filename;
        return trim($filename, ' .');
    }

    private function storageDir(): string {
        $root = $_SERVER['DOCUMENT_ROOT'] ?? getcwd();
        return rtrim($root, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR . 'storage';
    }
}
