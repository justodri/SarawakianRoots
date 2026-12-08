<?php
// auth/validation.php — M2 registration / profile validation rules.
// Matches M1's `users` table in sarawakian_roots (full_name, user_email, user_phone,
// user_address, address_postcode, address_city, address_state, password_hash, user_role).
// Shared by register.php and profile.php so the rules live in one place.

const MY_STATES = [
    'Johor', 'Kedah', 'Kelantan', 'Melaka', 'Negeri Sembilan', 'Pahang',
    'Perak', 'Perlis', 'Pulau Pinang', 'Sabah', 'Sarawak', 'Selangor',
    'Terengganu', 'W.P. Kuala Lumpur', 'W.P. Labuan', 'W.P. Putrajaya',
];

/** Turn "+60 12-345 6789" into "0123456789". Returns digits only. */
function normalise_phone(string $phone): string
{
    $digits = preg_replace('/\D/', '', $phone);
    if (str_starts_with($digits, '60')) {
        $digits = '0' . substr($digits, 2);
    }
    return $digits;
}

/**
 * Validate the profile fields (used by both register and profile).
 * Returns [cleanData, errors] where errors is ['field' => 'message'].
 */
function validate_profile_fields(array $in): array
{
    $d = [
        'name'     => trim($in['name'] ?? ''),
        'phone'    => normalise_phone(trim($in['phone'] ?? '')),
        'address'  => trim($in['address'] ?? ''),
        'postcode' => trim($in['postcode'] ?? ''),
        'city'     => trim($in['city'] ?? ''),
        'state'    => trim($in['state'] ?? ''),
    ];
    $e = [];

    if (!preg_match("/^[\p{L} .'@\/-]{2,100}$/u", $d['name'])) {
        $e['name'] = "Name must be 2–100 letters (spaces . ' - @ / allowed).";
    }
    // Malaysian phone number: mobile or office/landline
    //   mobile 01x       -> 10 or 11 digits, e.g. 012-345 6789
    //   KL/Selangor 03   -> 10 digits,       e.g. 03-1234 5678
    //   other states 04-07, 09 -> 9 digits,  e.g. 04-123 4567
    //   Sarawak/Sabah 082-089  -> 9 digits,  e.g. 082-123456
    if (!preg_match('/^(01\d{8,9}|03\d{8}|0[4-79]\d{7}|08[2-9]\d{6})$/', $d['phone'])) {
        $e['phone'] = 'Please enter a valid Malaysian phone number, including the area code for landlines.';
    }
    $len = mb_strlen($d['address']);
    if ($len < 10 || $len > 255) {
        $e['address'] = 'Address must be 10–255 characters.';
    }
    if (!preg_match('/^\d{5}$/', $d['postcode'])) {
        $e['postcode'] = 'Postcode must be 5 digits.';
    }
    if (!preg_match("/^[\p{L} .'-]{2,60}$/u", $d['city'])) {
        $e['city'] = 'City must be 2–60 letters.';
    }
    if (!in_array($d['state'], MY_STATES, true)) {
        $e['state'] = 'Please choose a state.';
    }
    return [$d, $e];
}

/** Password strength rule (registration + change password). Returns error or null. */
function password_error(string $pw, string $confirm): ?string
{
    if (strlen($pw) < 8 || strlen($pw) > 72
        || !preg_match('/[A-Z]/', $pw) || !preg_match('/[a-z]/', $pw)
        || !preg_match('/\d/', $pw) || !preg_match('/[^A-Za-z0-9]/', $pw)) {
        return 'Password needs 8+ chars with upper, lower, number and symbol.';
    }
    if ($pw !== $confirm) {
        return 'Passwords do not match.';
    }
    return null;
}

/**
 * Full registration validation. $pdo is used for the unique-email check.
 * Returns [cleanData, errors].
 */
function validate_registration(array $in, ?PDO $pdo): array
{
    [$d, $e] = validate_profile_fields($in);

    $d['email'] = strtolower(trim($in['email'] ?? ''));
    if (strlen($d['email']) > 120 || !filter_var($d['email'], FILTER_VALIDATE_EMAIL)) {
        $e['email'] = 'Please enter a valid email.';
    } elseif ($pdo) {
        $st = $pdo->prepare('SELECT 1 FROM users WHERE user_email = ?');
        $st->execute([$d['email']]);
        if ($st->fetchColumn()) {
            $e['email'] = 'This email is already registered.';
        }
    }

    $pwErr = password_error($in['password'] ?? '', $in['confirm_password'] ?? '');
    if ($pwErr) {
        $e[str_contains($pwErr, 'match') ? 'confirm_password' : 'password'] = $pwErr;
    } else {
        $d['password'] = $in['password'];
    }
    return [$d, $e];
}

/**
 * Seller shop fields (register_seller.php). Matches seller_profiles(shop_name VARCHAR(100), description TEXT).
 * Returns [cleanData, errors].
 */
function validate_seller_fields(array $in, ?PDO $pdo, ?int $exceptUserId = null): array
{
    $d = [
        'shop_name'        => trim(preg_replace('/\s+/', ' ', $in['shop_name'] ?? '')),
        'shop_description' => trim($in['shop_description'] ?? ''),
    ];
    $e = [];

    if (!preg_match("/^[\p{L}\p{N} .,'&()-]{3,100}$/u", $d['shop_name'])) {
        $e['shop_name'] = "Shop name must be 3–100 characters (letters, numbers, spaces . , ' & ( ) -).";
    } elseif ($pdo) {
        // $exceptUserId: when a rejected seller re-applies, their own old shop name is allowed.
        $st = $pdo->prepare('SELECT 1 FROM seller_profiles WHERE LOWER(shop_name) = LOWER(?) AND user_id <> ?');
        $st->execute([$d['shop_name'], $exceptUserId ?? 0]);
        if ($st->fetchColumn()) {
            $e['shop_name'] = 'This shop name is already taken.';
        }
    }
    $len = mb_strlen($d['shop_description']);
    if ($len < 20 || $len > 1000) {
        $e['shop_description'] = 'Shop description must be 20–1000 characters.';
    }
    if (empty($in['agree_terms'])) {
        $e['agree_terms'] = 'You must agree to the seller terms.';
    }
    return [$d, $e];
}
