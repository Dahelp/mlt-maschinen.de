<?php
declare(strict_types=1);
namespace Mlt\Services;
use Mlt\{Config, Database};

/** Local inbox is authoritative; mail notification failure never loses an enquiry. */
final class NotificationService
{
    public function sendTest(?callable $transport = null): bool
    {
        if (Config::get('contact_delivery', 'inbox') !== 'mail') return false;
        $from = (string)Config::get('mail_from', '');
        $to = (string)Config::get('mail_to', $from);
        foreach ([$from, $to] as $address) if (!filter_var($address, FILTER_VALIDATE_EMAIL) || preg_match('/[\r\n]/', $address)) return false;
        $subject = '=?UTF-8?B?' . base64_encode('Проверка сайта mlt-maschinen.de') . '?=';
        $body = "Тестовое уведомление после публикации нового сайта https://mlt-maschinen.de/.\nЭто согласованная проверка почтового транспорта, не заявка покупателя.\n";
        $headers = ['From' => 'MLT Maschinenhandel <' . $from . '>', 'MIME-Version' => '1.0', 'Content-Type' => 'text/plain; charset=UTF-8', 'Content-Transfer-Encoding' => 'base64'];
        try {
            $send = $transport ?? static fn($recipient, $title, $content, $fields, $sender) => mail($recipient, $title, $content, $fields, '-f' . $sender);
            return (bool)$send($to, $subject, chunk_split(base64_encode($body)), $headers, $from);
        } catch (\Throwable $error) { return false; }
    }
    public function deliver(int $id, ?callable $transport = null): bool
    {
        if (Config::get('contact_delivery', 'inbox') !== 'mail') return false;
        $inquiry = Database::one('SELECT * FROM inquiries WHERE id=?', [$id]);
        if (!$inquiry || $inquiry['notification_state'] === 'submitted') return false;
        $from = (string)Config::get('mail_from', '');
        $to = (string)Config::get('mail_to', $from);
        foreach ([$from, $to, $inquiry['email']] as $address) {
            if (!filter_var($address, FILTER_VALIDATE_EMAIL) || preg_match('/[\r\n]/', $address)) {
                error_log('MLT notification rejected an invalid address; inquiry retained: ' . $id);
                return false;
            }
        }
        $claimed = Database::execute("UPDATE inquiries SET notification_state='sending',notification_attempts=notification_attempts+1 WHERE id=? AND notification_state IN ('inbox','failed') AND notification_attempts<5", [$id]);
        if (!$claimed) return false;
        $subject = '=?UTF-8?B?' . base64_encode('Neue Anfrage auf mlt-maschinen.de · #' . $id) . '?=';
        $body = "Neue Anfrage #{$id}\n\nName: {$inquiry['name']}\nE-Mail: {$inquiry['email']}\nTelefon: {$inquiry['phone']}\nMaschine: {$inquiry['machine_title']}\n\n{$inquiry['message']}\n\nIm CMS bearbeiten: " . Config::base() . '/admin/inquiries/' . $id . "\n";
        $headers = ['From' => 'MLT Maschinenhandel <' . $from . '>', 'Reply-To' => $inquiry['email'], 'MIME-Version' => '1.0', 'Content-Type' => 'text/plain; charset=UTF-8', 'Content-Transfer-Encoding' => 'base64'];
        try {
            $send = $transport ?? static fn($recipient, $title, $content, $fields, $sender) => mail($recipient, $title, $content, $fields, '-f' . $sender);
            $submitted = (bool)$send($to, $subject, chunk_split(base64_encode($body)), $headers, $from);
        } catch (\Throwable $error) {
            $submitted = false;
        }
        Database::execute('UPDATE inquiries SET notification_state=? WHERE id=?', [$submitted ? 'submitted' : 'failed', $id]);
        if (!$submitted) error_log('MLT mail transport failed; inquiry remains available in CMS: ' . $id);
        return $submitted;
    }
}
