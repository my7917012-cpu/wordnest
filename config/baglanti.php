
<?php

$host = getenv('WORDNEST_DB_HOST') ?: 'localhost';
$veritabani = getenv('WORDNEST_DB_NAME') ?: 'wordnest';
$kullanici = getenv('WORDNEST_DB_USER') ?: 'root';
$sifre = getenv('WORDNEST_DB_PASSWORD') ?: '';

try {
    $db = new PDO(
        "mysql:host=$host;dbname=$veritabani;charset=utf8mb4",
        $kullanici,
        $sifre
    );

    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    die("Veritabanı bağlantısı başarısız!");
}

/** Runs only an allow-listed WordNest stored procedure; all application writes are audited in SQL. */
function wnCallProcedure(PDO $db, string $procedure, array $parameters = []): void
{
    static $allowed = [
        'sp_record_user_event', 'sp_register_user', 'sp_set_email_code', 'sp_verify_email',
        'sp_store_password_reset_code', 'sp_clear_password_reset_code', 'sp_record_password_reset_failure', 'sp_reset_password', 'sp_update_profile',
        'sp_change_password', 'sp_change_user_role', 'sp_create_category', 'sp_create_story',
        'sp_update_story_status', 'sp_create_chapter', 'sp_update_chapter', 'sp_delete_chapter',
        'sp_delete_story', 'sp_add_book', 'sp_delete_book', 'sp_cache_book_content',
        'sp_save_reading_progress', 'sp_increment_story_views', 'sp_delete_user',
        'sp_toggle_story_like', 'sp_rate_story', 'sp_add_story_comment', 'sp_add_chapter_comment', 'sp_delete_story_comment',
        'sp_toggle_book_favorite', 'sp_send_user_message', 'sp_mark_user_message_read', 'sp_add_notification', 'sp_mark_notification_read', 'sp_mark_all_notifications_read',
        'sp_log_profanity_block'
    ];
    if (!in_array($procedure, $allowed, true)) {
        throw new InvalidArgumentException('WordNest stored procedure is not allowed.');
    }
    $placeholders = implode(', ', array_fill(0, count($parameters), '?'));
    $statement = $db->prepare('CALL ' . $procedure . '(' . $placeholders . ')');
    $statement->execute($parameters);
    while ($statement->nextRowset()) {
        // Drain procedure result sets so the PDO connection is ready for the next query.
    }
    $statement->closeCursor();
}

