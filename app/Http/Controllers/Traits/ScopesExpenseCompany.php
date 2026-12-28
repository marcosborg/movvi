<?php

namespace App\Http\Controllers\Traits;

trait ScopesExpenseCompany
{
    private function expenseCompany(): int
    {
        $selected = (int) session('company_id');
        $user = auth()->user();
        abort_unless($user, 403);
        if ($user->hasRole('Admin')) {
            return $selected;
        }

        $company = (int) ($user->company?->id ?: $user->driver()->where('company_id', $selected)->value('company_id'));
        abort_unless($company && (!$selected || $selected === $company), 403);
        return $company;
    }

    private function requireExpenseCompany(?int $company): void
    {
        $scope = $this->expenseCompany();
        abort_if($scope && $company !== $scope, 403);
    }
}
