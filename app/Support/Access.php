<?php

namespace App\Support;

use App\Models\Problem;
use App\Models\Room;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/* Правила видимости данных по ролям */
class Access
{
    /* Аудитории, которые пользователь вправе видеть */
    public static function rooms(User $user): Builder
    {
        return match ($user->role->code) {
            'engineer' => Room::query(),
            'technician' => Room::whereIn('id', DB::table('round_rooms')
                ->join('rounds', 'rounds.id', '=', 'round_rooms.round_id')
                ->where('rounds.technician_id', $user->id)
                ->where('rounds.status', '!=', 'cancelled')
                ->select('round_rooms.room_id')),
            default => Room::whereIn('id', DB::table('room_user')
                ->where('user_id', $user->id)
                ->select('room_id')),
        };
    }

    public static function canSeeRoom(User $user, int $roomId): bool
    {
        return self::rooms($user)->whereKey($roomId)->exists();
    }

    /* Число на вкладке Заявки */
    public static function problemBadge(User $user): int
    {
        return match ($user->role->code) {
            'engineer' => Problem::where('status', 'new')->count(),
            'technician' => Problem::where('technician_id', $user->id)->open()->count(),
            default => Problem::where('author_id', $user->id)->unseenByAuthor()->count(),
        };
    }
}
