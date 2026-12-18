<?php
/**
 * RK ADMIN — SHARED FILE UPLOAD HELPER
 *
 * Every admin upload goes through rk_store_upload(), so the size, type and
 * content checks live in one place. Each page passes only what differs from
 * the defaults below.
 */

const RK_IMAGE_EXTS  = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
const RK_IMAGE_MIMES = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];

/**
 * Validates one uploaded file and moves it into place.
 * Checks run in this order: size, extension, real content type, folder, move.
 *
 * @param array $file    One entry of $_FILES: name, tmp_name, size.
 * @param array $options dir          Absolute folder, with trailing slash (required)
 *                       rel          Path stored in the database, with trailing slash (required)
 *                       name         File name without extension (required)
 *                       exts         Allowed extensions, lower case
 *                       mimes        Allowed content types
 *                       max_mb       Largest size in MB
 *                       mime_aliases [ext => [reported type => type to check]]
 *                       check_image  Also require getimagesize() to read the file
 *                       save_ext     Extension to save with, when it differs from the upload
 *                       dir_mode     Permissions for a new folder
 *                       msg_size, msg_ext, msg_mime, msg_save  Error messages;
 *                       %mime in msg_mime becomes the detected content type
 * @param mixed $error   Filled in when the upload is refused.
 * @return string|false  Stored relative path, or false with $error filled in.
 */
function rk_store_upload(array $file, array $options, &$error) {
    $options += [
        'exts'         => RK_IMAGE_EXTS,
        'mimes'        => RK_IMAGE_MIMES,
        'max_mb'       => 5,
        'mime_aliases' => [],
        'check_image'  => false,
        'save_ext'     => '',
        'dir_mode'     => 0777,
        'msg_size'     => 'Image size must not exceed 5MB.',
        'msg_ext'      => 'Allowed image formats: JPG, PNG, WEBP, GIF.',
        'msg_mime'     => 'Invalid image file content.',
        'msg_save'     => 'Failed to move uploaded file. Check folder permissions.',
    ];

    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

    if ($file['size'] > $options['max_mb'] * 1024 * 1024) {
        $error = $options['msg_size'];
        return false;
    }
    if (!in_array($ext, $options['exts'], true)) {
        $error = $options['msg_ext'];
        return false;
    }

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime  = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);

    $mime = $options['mime_aliases'][$ext][$mime] ?? $mime;

    if (!in_array($mime, $options['mimes'], true) || ($options['check_image'] && !@getimagesize($file['tmp_name']))) {
        $error = str_replace('%mime', htmlspecialchars((string)$mime), $options['msg_mime']);
        return false;
    }

    if (!is_dir($options['dir'])) {
        @mkdir($options['dir'], $options['dir_mode'], true);
    }

    $filename = $options['name'] . '.' . ($options['save_ext'] !== '' ? $options['save_ext'] : $ext);

    if (!move_uploaded_file($file['tmp_name'], $options['dir'] . $filename)) {
        $error = $options['msg_save'];
        return false;
    }

    return $options['rel'] . $filename;
}
