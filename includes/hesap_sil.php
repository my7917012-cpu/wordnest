<?php
/** Deletes a WordNest account through the audited database routine. */
function wnDeleteWordNestAccount(PDO $db, int $userId): void
{
    wnCallProcedure($db, 'sp_delete_user', [$userId, $userId]);
}