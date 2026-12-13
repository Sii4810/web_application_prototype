
<?php
require_once '../db_connect.php';
require_once '../auth_check.php';

start_secure_session();
requireRole('admin');

// Count registered members
$memberQuery = $conn->query(
    "SELECT COUNT(*) AS total FROM account WHERE role = 'member'"
);
$totalMembers = $memberQuery->fetch_assoc()['total'];

// Count all eBooks
$ebookQuery = $conn->query(
    "SELECT COUNT(*) AS total FROM ebook"
);
$totalEbooks = $ebookQuery->fetch_assoc()['total'];

// Count active eBooks
$activeQuery = $conn->query(
    "SELECT COUNT(*) AS total FROM ebook WHERE is_active = 1"
);
$activeEbooks = $activeQuery->fetch_assoc()['total'];

// Get total revenue from successful payments
$revenueQuery = $conn->query(
    "SELECT COALESCE(SUM(amount), 0) AS total_revenue
     FROM payment
     WHERE payment_status = 'Success'"
);
$totalRevenue = (float) $revenueQuery->fetch_assoc()['total_revenue'];

// Count successful transactions
$transactionQuery = $conn->query(
    "SELECT COUNT(*) AS total
     FROM payment
     WHERE payment_status = 'Success'"
);
$totalTransactions = (int) $transactionQuery->fetch_assoc()['total'];

// Calculate average order value
$averageOrderValue = $totalTransactions > 0
    ? $totalRevenue / $totalTransactions
    : 0;

// Get monthly sales revenue
$monthlySalesQuery = $conn->query(
   "SELECT
        DATE_FORMAT(payment_date, '%b %Y') AS month_label,
        DATE_FORMAT(payment_date, '%Y-%m') AS month_sort,
        SUM(amount) AS monthly_revenue
    FROM payment
    WHERE payment_status = 'Success'
    GROUP BY DATE_FORMAT(payment_date, '%Y-%m'),
             DATE_FORMAT(payment_date, '%b %Y')
    ORDER BY month_sort ASC"
);

// Prepare arrays for chart.js
$monthlyLabels = [];
$monthlyRevenue = [];

while ($row = $monthlySalesQuery->fetch_assoc()) {
    $monthlyLabels[] = $row['month_label'];
    $monthlyRevenue[] = (float) $row['monthly_revenue'];
}

// Get selected transaction period
$period = $_GET['period'] ?? 'all';

// Only allow these four filter options
$allowedPeriods = ['all', 'daily', 'weekly', 'monthly'];

if (!in_array($period, $allowedPeriods, true)) {
    $period = 'all';
}

// Set date condition based on selected period
$dateCondition = '';

switch ($period) {
    case 'daily':
        $dateCondition = "AND DATE(p.payment_date) = CURDATE()";
        break;

    case 'weekly':
        $dateCondition = "AND p.payment_date >= DATE_SUB(NOW(), INTERVAL 7 DAY)
                          AND p.payment_date <= NOW()";
        break;
    
    case 'monthly':
        $dateCondition = "AND YEAR(p.payment_date) = YEAR(CURDATE())
                          AND MONTH(p.payment_date) = MONTH(CURDATE())";
        break;
}

// Retrieve filtered transactions
$transactionReportQuery = $conn->query(
    "SELECT
        p.payment_id,
        p.order_id,
        a.name AS customer_name,
        p.payment_date,
        p.amount,
        p.payment_method,
        p.payment_status
    FROM payment p
    INNER JOIN customer_order co
        ON p.order_id = co.order_id
    INNER JOIN account a
        ON co.account_id = a.account_id
    WHERE p.payment_status = 'Success'
    $dateCondition
    ORDER BY p.payment_date DESC"
);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            background: #f4f4f4;
        }

        header {
            background: #263238;
            color: white;
            padding: 20px;
        }

        nav {
            background: #37474f;
            padding: 15px;
        }

        nav a {
            color: white;
            text-decoration: none;
            margin-right: 20px;
        }

        .container {
            padding: 25px;
        }

        .cards {
            display: grid;
            grid-template-columns: repeat(6, minmax(0, 1fr));
            gap: 20px;
        }

        .card {
            background: white;
            padding: 25px;
            border-radius: 8px;
            min-width: 0;
            box-sizing: border-box;
            box-shadow: 0 2px 5px #ccc;
        }

        .card h2 {
            font-size: 30px;
            color: #263238;
        }

        .chart-container {
            background: white;
            padding: 25px;
            margin-top: 25px;
            border-radius: 8px;
            box-shadow: 0 2px 5px #ccc;
            width: 100%;
            box-sizing: border-box;
        }

        .chart-wrapper {
            position: relative;
            height: 550px;
            width: 100%;
        }

        @media (max-width: 1100px) {
            .cards {
                grid-template-columns: repeat(3, 1fr);
            }
        }

        @media (max-width: 650px) {
            .cards {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        .transaction-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
            background: white;
        }

        .transaction-table th,
        .transaction-table td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }

        .transaction-table th {
            background: #263238;
            color: white;
        }

        .transaction-table tr:hover {
            background: #f5f5f5;
        }
        
        #exportPdfBtn {
            background: #263238;
            color: white;
            border: none;
            padding: 10px 18px;
            margin-top: 15px;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
        }

        #exportPdfBtn:hover {
            background: #37474f;
        }

    </style>
</head>
<body>

<header>
    <h1>Admin Dashboard</h1>
    <p>Welcome, <?php echo h($_SESSION['name'] ?? 'Admin'); ?>!</p>
</header>

<nav>
    <a href="dashboard.php">Dashboard</a>
    <a href="members.php">Manage Members</a>
    <a href="items.php">Manage eBooks</a>
    <a href="../logout.php">Logout</a>
</nav>

<div class="container">
    <h2>Dashboard Overview</h2>

    <div class="cards">
        <div class="card">
            <h3>Total Members</h3>
            <h2><?php echo $totalMembers; ?></h2>
        </div>

        <div class="card">
            <h3>Total eBooks</h3>
            <h2><?php echo $totalEbooks; ?></h2>
        </div>

        <div class="card">
            <h3>Active eBooks</h3>
            <h2><?php echo $activeEbooks; ?></h2>
        </div>

        <div class="card">
            <h3>Total Revenue</h3>
            <h2>RM <?php echo number_format($totalRevenue, 2); ?></h2>
        </div>

        <div class="card">
            <h3>Total Transactions</h3>
            <h2><?php echo $totalTransactions; ?></h2>
        </div>

        <div class="card">
            <h3>Average Order Value</h3>
            <h2>RM <?php echo number_format($averageOrderValue, 2); ?></h2>
        </div>
    </div>

    <!-- Monthly Sales Chart -->
    <div class="chart-container">
        <h3>Monthly Sales Revenue</h3>

        <div class="chart-wrapper">
            <canvas id="salesChart"></canvas>
        </div>
    </div>

    <!-- Transaction Report -->
     <div class="chart-container">
        <h3>Transaction Report</h3>

        <form method="GET" action="dashboard.php">
            <label for="period">Filter by period:</label>

            <select name="period" id="period">
                <option value="all" <?php echo $period === 'all' ? 'selected' : ''; ?>>
                    All Transactions
                </option>

                <option value="daily" <?php echo $period === 'daily' ? 'selected' : ''; ?>>
                    Daily
                </option>

                <option value="weekly" <?php echo $period === 'weekly' ? 'selected' : ''; ?>>
                    Weekly
                </option>
                
                <option value="monthly" <?php echo $period === 'monthly' ? 'selected' : ''; ?>>
                    Monthly
                </option>
            </select>

            <button type="submit">Apply Filter</button>
        </form>
        <button type="button" id="exportPdfBtn">
            Export PDF
        </button>
        <table class="transaction-table">
            <thead>
                <tr>
                    <th>Payment ID</th>
                    <th>Order ID</th>
                    <th>Payment Date</th>
                    <th>Customer Name</th>
                    <th>Amount (RM)</th>
                    <th>Payment Method</th>
                    <th>Status</th>
                </tr>
            </thead>

            <tbody>
                <?php if ($transactionReportQuery->num_rows > 0): ?>
                    
                    <?php while ($transaction = $transactionReportQuery->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo h($transaction['payment_id']); ?></td>
                            <td><?php echo h($transaction['order_id']); ?></td>
                            <td>
                                <?php echo date('d M Y, h:i A', strtotime($transaction['payment_date'])); ?>
                            </td>
                            <td><?php echo h($transaction['customer_name']); ?></td>
                            <td><?php echo number_format($transaction['amount'], 2); ?></td>
                            <td><?php echo h($transaction['payment_method']); ?></td>
                            <td><?php echo h($transaction['payment_status']); ?></td>
                        </tr>
                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="7">No transactions found for this period.</td>
                    </tr>
                
                <?php endif; ?>
            </tbody>
        </table>
    </div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.2/jspdf.umd.min.js"></script>

<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.8.4/jspdf.plugin.autotable.min.js"></script>

<script>
    // Get monthly sales data from PHP
    const monthLabels = <?php echo json_encode($monthlyLabels); ?>;
    const revenueData = <?php echo json_encode($monthlyRevenue); ?>;

    // Find the canvas element
    const ctx = document.getElementById('salesChart');

    // Create the sales chart
    new Chart(ctx, {
        type: 'bar',

        data: {
            labels: monthLabels,

            datasets: [{
                label: 'Monthly Revenue (RM)',
                data: revenueData,
                backgroundColor: 'rgba(54, 162, 235, 0.6)',
                borderColor: 'rgba(54, 162, 235, 1)',
                borderWidth: 1
            }]
        },

        options: {
            responsive: true,
            maintainAspectRatio: false,

            layout: {
                padding: {
                    bottom: 15
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    title: {
                        display: true,
                        text: 'Revenue (RM)'
                    }
                },

                x: {
                    title: {
                        display: true,
                        text: 'Month'
                    }
                }
            }
        }
    });
</script>

<script>
    document.getElementById('exportPdfBtn').addEventListener('click', function () {

        // Access jsPDF
        const { jsPDF } = window.jspdf;

        // Create a new PDF document
        const doc = new jsPDF('l', 'mm', 'a4');

        // Get the selected filter period
        const period = document.getElementById('period').value;

        // Set report title
        doc.setFontSize(18);
        doc.text('Transaction Report', 14, 15);

        // Add selected period
        doc.setFontSize(11);
        doc.text('Period: ' + period.toUpperCase(), 14, 23);

        // Add generation date
        doc.text(
            'Generated on: ' + new Date().toLocaleString(),
            14,
            30
        );

        // Extract transaction data from the HTML table
        doc.autoTable({
            html: '.transaction-table',
            startY: 38,
            theme: 'grid',

            styles: {
                fontSize: 9,
                cellPadding: 3
            },

            headStyles: {
                fillColor: [38, 50, 56]
            }
        });

        // Calculate total amount from displayed transactions
        const tableRows = document.querySelectorAll(
            '.transaction-table tbody tr'
        );

        let total = 0;

        tableRows.forEach(function (row) {
            const amountCell = row.cells[4];

            if (amountCell) {
                const amount = parseFloat(amountCell.textContent.trim());

                if (!isNaN(amount)) {
                    total += amount;
                }
            }
        });

        // Add total amount after the table
        doc.text(
            'Total Revenue: RM ' + total.toFixed(2),
            14,
            doc.lastAutoTable.finalY + 10
        );

        // Download PDF
        doc.save('transaction_report.pdf');
    });
</script>

</body>
</html>
