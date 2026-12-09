<?php

namespace App\Support;

use App\Models\Problem;
use App\Models\Room;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Роли и правила видимости. Новая роль добавляется в ROLES и в match ниже.
 */
class Access
{
    public const ENGINEER = 'engineer';
    public const TECHNICIAN = 'technician';
    public const TEACHER = 'teacher';

    public const ROLES = [
        self::ENGINEER => 'Инженер',
        self::TECHNICIAN => 'Техник',
        self::TEACHER => 'Преподаватель',
    ];

    /** Роль пользователя. Пользователь без роли считается инженером (старые учетные записи). */
    public static function role(?User $user = null): string
    {
        $user ??= auth()->user();

        return $user?->role ?? self::ENGINEER;
    }

    public static function is(string ...$roles): bool
    {
        return in_array(self::role(), $roles, true);
    }

    /** Аудитории, которые пользователь вправе видеть. */
    public static function rooms(User $user): Builder
    {
        return match (self::role($user)) {
            self::ENGINEER => Room::query(),
            self::TECHNICIAN => Room::whereIn('id', DB::table('round_rooms')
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

    /** Число на вкладке «Заявки». */
    public static function problemBadge(User $user): int
    {
        return match (self::role($user)) {
            self::ENGINEER => Problem::where('status', 'new')->count(),
            self::TECHNICIAN => Problem::where('technician_id', $user->id)->open()->count(),
            default => Problem::where('author_id', $user->id)->unseenByAuthor()->count(),
        };
    }
}
