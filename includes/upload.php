<?php
// ------------------------------------------------------------
// upload.php: saves a shoe photo safely (Cookbook ch. 2.3.1).
//
// Rules, following the book's "secure upload" checklist and adding a few:
//  1. It must really be an uploaded file          (is_uploaded_file)
//  2. It must be small enough                     (MAX_IMAGE_BYTES)
//  3. Its CONTENT must be a JPEG, PNG or WebP     (finfo + getimagesize)
//     The file NAME can lie ("photo.jpg" can be a PHP script), so we
//     never trust the name or the browser's claimed type.
//  4. We give it a new random name                (nobody can overwrite files
//                                                  or guess other uploads)
//  5. The uploads folder can't run PHP            (uploads/.htaccess)
// ------------------------------------------------------------

const MAX_IMAGE_BYTES = 3 * 1024 * 1024;   // 3 MB
const UPLOAD_DIR      = __DIR__ . '/../uploads/products/';
const UPLOAD_URL      = 'uploads/products/';  // what we save in the database

/** The image types we accept: real content type => file extension we'll use. */
const ALLOWED_IMAGE_TYPES = [
    'image/jpeg' => 'jpg',
    'image/png'  => 'png',
    'image/webp' => 'webp',
];

/**
 * Save an uploaded photo from $_FILES['photo'].
 * Returns ['path' => 'uploads/products/abc123.jpg'] on success,
 *      or ['error' => 'A message for the admin'] on failure.
 */
function save_product_image(array $file): array
{
    // PHP reports problems in $file['error'] before we even see the file.
    if ($file['error'] === UPLOAD_ERR_INI_SIZE || $file['error'] === UPLOAD_ERR_FORM_SIZE) {
        return ['error' => 'That photo is too big. Please use one under 3 MB.'];
    }
    if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
        return ['error' => 'The photo didn\'t upload. Please try again.'];
    }
    if ($file['size'] > MAX_IMAGE_BYTES) {
        return ['error' => 'That photo is too big. Please use one under 3 MB.'];
    }

    // Look INSIDE the file to see what it really is.
    $realType = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    if (!isset(ALLOWED_IMAGE_TYPES[$realType]) || getimagesize($file['tmp_name']) === false) {
        return ['error' => 'Please upload a JPG, PNG or WebP photo.'];
    }

    if (!is_dir(UPLOAD_DIR) && !mkdir(UPLOAD_DIR, 0755, true)) {
        return ['error' => 'Could not create the uploads folder. Check folder permissions.'];
    }

    // Brand-new random name, e.g. 9f86d081884c7d65.jpg. The extension comes
    // from the real content type, never from the uploaded name.
    $newName = bin2hex(random_bytes(16)) . '.' . ALLOWED_IMAGE_TYPES[$realType];

    if (!move_uploaded_file($file['tmp_name'], UPLOAD_DIR . $newName)) {
        return ['error' => 'Could not save the photo. Check folder permissions.'];
    }

    return ['path' => UPLOAD_URL . $newName];
}

/** Delete a photo we uploaded earlier (never the placeholder or anything outside uploads/). */
function delete_product_image(?string $path): void
{
    if ($path && strpos($path, UPLOAD_URL) === 0) {
        $fullPath = UPLOAD_DIR . basename($path);
        if (is_file($fullPath)) {
            unlink($fullPath);
        }
    }
}
