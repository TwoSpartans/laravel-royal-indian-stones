<?php

namespace App\Services\Portal;

use App\Models\LeaveBalance;
use App\Models\LeaveType;
use App\Models\User;

class LeaveBalances
{
    /**
     * The balance for one year. A person who has none yet starts the current or next year with the
     * standard allowance of the leave type. Other missing years stay missing.
     */
    public function forYear(User $user, LeaveType $type, int $year): ?LeaveBalance
    {
        $balance = LeaveBalance::query()
            ->where('user_id', $user->id)
            ->where('leave_type_id', $type->id)
            ->where('year', $year)
            ->first();

        if ($balance instanceof LeaveBalance || ! in_array($year, [(int) now()->year, (int) now()->year + 1], true)) {
            return $balance;
        }

        return LeaveBalance::query()->createOrFirst(
            ['user_id' => $user->id, 'leave_type_id' => $type->id, 'year' => $year],
            ['allocated' => $this->standardAllowance($type), 'used' => 0],
        );
    }

    /**
     * The balance to show for this year. Reading a page never writes a row.
     */
    public function current(User $user): ?LeaveBalance
    {
        $year = (int) now()->year;
        $balance = LeaveBalance::query()
            ->with('type')
            ->where('user_id', $user->id)
            ->where('year', $year)
            ->whereHas('type', fn ($query) => $query->where('is_active', true))
            ->first();
        if ($balance instanceof LeaveBalance) {
            return $balance;
        }

        $type = LeaveType::query()->where('is_active', true)->where('code', 'leave')->first();
        if (! $type instanceof LeaveType) {
            return null;
        }

        return (new LeaveBalance([
            'user_id' => $user->id,
            'leave_type_id' => $type->id,
            'year' => $year,
            'allocated' => $this->standardAllowance($type),
            'used' => 0,
        ]))->setRelation('type', $type);
    }

    public function openCurrentYear(User $user): void
    {
        LeaveType::query()->where('is_active', true)->each(function (LeaveType $type) use ($user): void {
            $this->forYear($user, $type, (int) now()->year);
        });
    }

    private function standardAllowance(LeaveType $type): string|int
    {
        return $type->is_paid ? $type->annual_allowance : 0;
    }
}
