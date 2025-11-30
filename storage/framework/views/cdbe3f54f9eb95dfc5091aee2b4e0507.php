<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <style>
        body {
            font-family: 'dejavu sans', sans-serif;
            direction: rtl;
            text-align: right;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }
        table, th, td {
            border: 1px solid #444;
            padding: 6px;
        }
        th {
            background: #eee;
        }
        h2, h3 {
            margin: 0;
            padding: 5px 0;
        }
    </style>
</head>
<body>

    <h2>كشف حساب</h2>
    <h3>الكيان: <?php echo e($entity->name); ?></h3>

    <p><strong>إجمالي الدخل:</strong> <?php echo e(number_format($total_income, 2)); ?> ريال</p>
    <p><strong>إجمالي المصروف:</strong> <?php echo e(number_format($total_expense, 2)); ?> ريال</p>
    <p><strong>الرصيد:</strong> <?php echo e(number_format($balance, 2)); ?> ريال</p>

    <br>

    <table>
        <thead>
            <tr>
                <th>التاريخ</th>
                <th>النوع</th>
                <th>المبلغ</th>
                <th>الوصف</th>
            </tr>
        </thead>
        <tbody>
            <?php $__currentLoopData = $transactions; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $t): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <tr>
                <td><?php echo e($t->date); ?></td>
                <td><?php echo e($t->type === 'income' ? 'دخل' : 'مصروف'); ?></td>
                <td><?php echo e(number_format($t->amount, 2)); ?></td>
                <td><?php echo e($t->description ?? '-'); ?></td>
            </tr>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </tbody>
    </table>

</body>
</html>
<?php /**PATH D:\xampp_new\htdocs\laravel-project\DAILY-CASH\resources\views/PDF/entity-statement.blade.php ENDPATH**/ ?>