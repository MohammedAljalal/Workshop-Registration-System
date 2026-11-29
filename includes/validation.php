<?php
// Form validation functions

// Validate workshop create and edit input
function validateWorkshop(array $data): array
{
    $errors = [];

    if (empty(trim($data['title'] ?? ''))) {
        $errors[] = 'Workshop title is required.';
    } elseif (mb_strlen(trim($data['title'])) > 200) {
        $errors[] = 'Workshop title must not exceed 200 characters.';
    }

    if (empty(trim($data['description'] ?? ''))) {
        $errors[] = 'Description is required.';
    }

    if (empty($data['workshop_date'])) {
        $errors[] = 'Workshop date is required.';
    } elseif (!validateDate($data['workshop_date'])) {
        $errors[] = 'Please provide a valid date (YYYY-MM-DD).';
    }

    if (empty($data['start_time'])) {
        $errors[] = 'Start time is required.';
    }

    if (empty($data['end_time'])) {
        $errors[] = 'End time is required.';
    }

    if (!empty($data['start_time']) && !empty($data['end_time'])) {
        if (strtotime($data['end_time']) <= strtotime($data['start_time'])) {
            $errors[] = 'End time must be later than start time.';
        }
    }

    if (empty(trim($data['location'] ?? ''))) {
        $errors[] = 'Location is required.';
    }

    if (!isset($data['capacity']) || $data['capacity'] === '') {
        $errors[] = 'Capacity is required.';
    } elseif (!is_numeric($data['capacity']) || (int)$data['capacity'] < 1) {
        $errors[] = 'Capacity must be a positive whole number.';
    }

    return $errors;
}

// Validate student account registration input
function validateRegistrationForm(array $data): array
{
    $errors = [];

    if (empty(trim($data['full_name'] ?? ''))) {
        $errors[] = 'Full name is required.';
    } elseif (mb_strlen(trim($data['full_name'])) < 3) {
        $errors[] = 'Full name must be at least 3 characters.';
    }

    if (empty(trim($data['email'] ?? ''))) {
        $errors[] = 'Email address is required.';
    } elseif (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }

    if (empty($data['password'] ?? '')) {
        $errors[] = 'Password is required.';
    } elseif (strlen($data['password']) < 8) {
        $errors[] = 'Password must be at least 8 characters.';
    }

    if (($data['password'] ?? '') !== ($data['confirm_password'] ?? '')) {
        $errors[] = 'Passwords do not match.';
    }

    return $errors;
}

// Validate login form input
function validateLoginForm(array $data): array
{
    $errors = [];
    if (empty(trim($data['email'] ?? ''))) $errors[] = 'Email is required.';
    if (empty($data['password'] ?? ''))    $errors[] = 'Password is required.';
    return $errors;
}

// Validate student profile update input
function validateProfileForm(array $data): array
{
    $errors = [];

    if (empty(trim($data['full_name'] ?? ''))) {
        $errors[] = 'Full name is required.';
    }

    if (!empty($data['new_password'])) {
        if (strlen($data['new_password']) < 8) {
            $errors[] = 'New password must be at least 8 characters.';
        }
        if ($data['new_password'] !== ($data['confirm_password'] ?? '')) {
            $errors[] = 'New passwords do not match.';
        }
        if (empty($data['current_password'])) {
            $errors[] = 'Current password is required to change your password.';
        }
    }

    return $errors;
}

// Check if string matches expected date format
function validateDate(string $date, string $format = 'Y-m-d'): bool
{
    $d = DateTime::createFromFormat($format, $date);
    return $d && $d->format($format) === $date;
}
