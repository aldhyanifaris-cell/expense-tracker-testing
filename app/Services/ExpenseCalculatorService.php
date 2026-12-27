<?php

namespace App\Services;

use InvalidArgumentException;

/**
 * خدمة حسابات المصروفات والميزانية (منطق أعمال نقي بدون قاعدة بيانات أو طلبات HTTP).
 */
class ExpenseCalculatorService
{
    /**
     * جمع مصفوفة من مبالغ المصروفات مع التقريب لمنزلتين عشريتين.
     *
     * @param array<int|float|string> $amounts
     */
    public function calculateTotal(array $amounts): float
    {
        $totalAmount = 0.0;

        foreach ($amounts as $amount) {
            $numericAmount = (float) $amount;

            if ($numericAmount < 0) {
                throw new InvalidArgumentException('Expense amounts cannot be negative.');
            }

            $totalAmount = $totalAmount + $numericAmount;
        }

        $roundedTotal = round($totalAmount, 2);

        return $roundedTotal;
    }

    /**
     * حساب المبلغ المتبقي من الميزانية (أو قيمة سالبة في حال تجاوز الميزانية).
     */
    public function calculateRemainingBudget(float $budget, float $totalSpent): float
    {
        if ($budget < 0) {
            throw new InvalidArgumentException('Budget cannot be negative.');
        }

        if ($totalSpent < 0) {
            throw new InvalidArgumentException('Total spent cannot be negative.');
        }

        $remainingBudget = $budget - $totalSpent;
        $roundedRemaining = round($remainingBudget, 2);

        return $roundedRemaining;
    }

    /**
     * حساب النسبة المئوية لاستهلاك الميزانية مع منع القسمة على صفر.
     */
    public function calculateBudgetUsagePercentage(float $budget, float $totalSpent): float
    {
        if ($budget <= 0) {
            throw new InvalidArgumentException('Budget must be greater than zero.');
        }

        if ($totalSpent < 0) {
            throw new InvalidArgumentException('Total spent cannot be negative.');
        }

        $usageRatio = $totalSpent / $budget;
        $usagePercentage = $usageRatio * 100;
        $roundedPercentage = round($usagePercentage, 2);

        return $roundedPercentage;
    }

    /**
     * تطبيق نسبة خصم مئوية (بين 0 و 100) على مبلغ محدد.
     */
    public function applyDiscount(float $amount, float $percent): float
    {
        if ($amount < 0) {
            throw new InvalidArgumentException('Amount cannot be negative.');
        }

        if ($percent < 0 || $percent > 100) {
            throw new InvalidArgumentException('Discount percentage must be between 0 and 100.');
        }

        $discountFactor = $percent / 100;
        $discountValue = $amount * $discountFactor;
        $finalPrice = $amount - $discountValue;
        $roundedFinalPrice = round($finalPrice, 2);

        return $roundedFinalPrice;
    }

    /**
     * حساب متوسط المصروفات مع إرجاع 0.0 بأمان إذا كانت القائمة فارغة.
     *
     * @param array<int|float|string> $amounts
     */
    public function calculateAverageExpense(array $amounts): float
    {
        $itemCount = count($amounts);

        if ($itemCount === 0) {
            return 0.0;
        }

        $totalAmount = $this->calculateTotal($amounts);
        $averageAmount = $totalAmount / $itemCount;
        $roundedAverage = round($averageAmount, 2);

        return $roundedAverage;
    }
}
