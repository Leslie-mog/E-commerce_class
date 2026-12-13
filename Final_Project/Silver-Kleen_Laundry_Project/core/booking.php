<?php
/*
 * AI Contribution: 35%
 * Independent Contribution: 65%
 *
 * AI-assisted sections:
 * - Initial date-parsing check and the shape of the function that returns clean data plus error messages.
 *
 * Independently developed:
 * - Silver Kleen slots from 7:00 AM to 6:30 PM, closed on Sundays, booked up to 60 days ahead.
 * - Paystack or pay-at-counter as the only two payment choices on checkout.
 */
// Drop-off booking rules shared by the checkout form (HTML attributes) and the server-side check.
const BOOKING_SLOTS = ['7:00 AM – 9:00 AM', '9:00 AM – 11:00 AM', '11:00 AM – 1:00 PM', '1:00 PM – 3:00 PM', '3:00 PM – 5:00 PM', '5:00 PM – 6:30 PM'];
const BOOKING_DAYS_AHEAD = 60;
const BOOKING_NOTES_MAX = 500;

function booking_min_date(): string { return date('Y-m-d'); }
function booking_max_date(): string { return date('Y-m-d', strtotime('+' . BOOKING_DAYS_AHEAD . ' days')); }

/** Validates the checkout form. Returns [clean data, list of error messages]. */
function booking_input(): array {
    $date = trim((string)($_POST['dropoff_date'] ?? ''));
    $slot = (string)($_POST['dropoff_slot'] ?? '');
    $notesRaw = trim((string)($_POST['special_notes'] ?? ''));
    $notes = clean_text($notesRaw, BOOKING_NOTES_MAX);
    $method = (string)($_POST['payment_method'] ?? '');

    $errors = [];
    $parsed = DateTime::createFromFormat('!Y-m-d', $date);
    if (!$parsed || $parsed->format('Y-m-d') !== $date) $errors[] = 'Choose a drop-off date.';
    elseif ($date < booking_min_date() || $date > booking_max_date()) $errors[] = 'Choose a drop-off date between today and ' . date('j M Y', strtotime(booking_max_date())) . '.';
    elseif ($parsed->format('N') === '7') $errors[] = 'We are closed on Sundays. Choose Monday to Saturday.';
    if (!in_array($slot, BOOKING_SLOTS, true)) $errors[] = 'Choose a drop-off time slot.';
    if (mb_strlen($notesRaw) > BOOKING_NOTES_MAX) $errors[] = 'Keep care notes under ' . BOOKING_NOTES_MAX . ' characters.';
    if (!in_array($method, ['paystack', 'counter'], true)) $errors[] = 'Choose how you would like to pay.';
    return [compact('date', 'slot', 'notes', 'method'), $errors];
}
