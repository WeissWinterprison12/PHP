<?php
session_start();
include 'includes/db.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header('Location: login.php');
    exit;
}

$totals = [
    'day' => 0,
    'week' => 0,
    'month' => 0,
    'year' => 0
];

$queries = [
    'day' => "SELECT SUM(total_amount) AS total FROM orders WHERE DATE(placed_at) = CURDATE() AND status NOT IN ('cancelled', 'refunded')",
    'week' => "SELECT SUM(total_amount) AS total FROM orders WHERE YEARWEEK(placed_at, 1) = YEARWEEK(CURDATE(), 1) AND status NOT IN ('cancelled', 'refunded')",
    'month' => "SELECT SUM(total_amount) AS total FROM orders WHERE MONTH(placed_at) = MONTH(CURDATE()) AND YEAR(placed_at) = YEAR(CURDATE()) AND status NOT IN ('cancelled', 'refunded')",
    'year' => "SELECT SUM(total_amount) AS total FROM orders WHERE YEAR(placed_at) = YEAR(CURDATE()) AND status NOT IN ('cancelled', 'refunded')"
];

foreach ($queries as $key => $query) {
    $result = mysqli_query($conn, $query);
    $row = mysqli_fetch_assoc($result);
    $totals[$key] = $row['total'] ?? 0;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Dashboard | Archive Threads</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="icon" type="image/x-icon" href="/archive_threads/images/favicon.ico">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        body {
            margin: 0;
            font-family: 'Segoe UI', sans-serif;
            background: #f5f5f5;
            color: #222;
        }

        header {
            background: #111;
            color: white;
            padding: 20px 40px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        header h1 {
            margin: 0;
            font-size: 24px;
            letter-spacing: 1px;
        }

        nav a {
            color: white;
            text-decoration: none;
            margin-left: 20px;
            font-weight: 500;
            transition: color 0.2s;
        }

        nav a:hover {
            color: #ccc;
        }

        main {
            padding: 40px;
        }

        h2 {
            font-size: 22px;
            margin-bottom: 20px;
        }

        .sales-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 20px;
            margin-bottom: 40px;
        }

        .card {
            background: white;
            border-radius: 8px;
            padding: 20px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.05);
            transition: transform 0.3s ease;
            opacity: 0;
            transform: translateY(20px);
            animation: fadeUp 0.8s forwards;
        }

        .card:nth-child(1) { animation-delay: 0s; }
        .card:nth-child(2) { animation-delay: 0.2s; }
        .card:nth-child(3) { animation-delay: 0.4s; }
        .card:nth-child(4) { animation-delay: 0.6s; }

        .card h3 {
            margin: 0 0 10px;
            font-size: 16px;
            color: #555;
        }

        .card p {
            font-size: 20px;
            font-weight: bold;
            color: #111;
        }

        .chart-container {
            background: white;
            border-radius: 8px;
            padding: 30px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.05);
            max-width: 100%;
            margin-top: 20px;
            opacity: 0;
            transform: translateY(20px);
            animation: fadeUp 0.8s forwards;
            animation-delay: 0.8s;
        }

        canvas {
            width: 100% !important;
            max-height: 400px;
        }

        .info {
            font-size: 16px;
            color: #555;
            margin-top: 40px;
        }

        @keyframes fadeUp {
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @media (max-width: 768px) {
            header {
                flex-direction: column;
                align-items: flex-start;
            }

            nav {
                margin-top: 10px;
            }
        }

        .fade-up {
            opacity: 0;
            transform: translateY(20px);
            animation: fadeUp 0.8s forwards;
            }

            @keyframes fadeUp {
            to {
                opacity: 1;
                transform: translateY(0);
            }
            }
        
        .sales-summary {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 16px;
            margin: 20px 0;
        }

        .sales-card {
            background-color: #ffffff;
            border: 1px solid #e5e7eb;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 2px 6px rgba(0,0,0,0.05);
            transition: transform 0.2s ease;
        }

        .sales-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.08);
        }

        .sales-title {
            font-size: 14px;
            color: #6b7280;
            margin-bottom: 6px;
        }

        .sales-amount {
            font-size: 22px;
            font-weight: bold;
            color: #111827;
        }
                    
    </style>
</head>
<body>

<header>
    <h1>Archive Threads Admin Dashboard</h1>
    <nav>
        <a href="admin_products.php">Products</a>
        <a href="admin_orders.php">Orders</a>
        <a href="logout.php">Logout</a>
    </nav>
</header>

<main>
  <h2>Sales Overview</h2>
  <div style="margin-bottom: 20px;">
    <label for="chartType">Select Chart Type:</label>
    <select id="chartType" onchange="renderSelectedChart()">
      <option value="line">Line Chart</option>
      <option value="bar">Bar Chart</option>
      <option value="area">Area Chart</option>
      <option value="scatter">Scatter Plot</option>
      <option value="dashboard">Dashboard (Combo)</option>
    </select>
  </div>

  <div id="chartWrapper" class="chart-container fade-up" style="animation-delay: 0.8s;">
    <canvas id="salesChart" style="max-width: 100%;"></canvas>
  </div>

    <div class="sales-summary">
    <div class="sales-card">
        <div class="sales-title">Today's Sales</div>
        <div class="sales-amount">₱<?= number_format($totals['day'], 2) ?></div>
    </div>
    <div class="sales-card">
        <div class="sales-title">This Week's Sales</div>
        <div class="sales-amount">₱<?= number_format($totals['week'], 2) ?></div>
    </div>
    <div class="sales-card">
        <div class="sales-title">This Month's Sales</div>
        <div class="sales-amount">₱<?= number_format($totals['month'], 2) ?></div>
    </div>
    <div class="sales-card">
        <div class="sales-title">This Year's Sales</div>
        <div class="sales-amount">₱<?= number_format($totals['year'], 2) ?></div>
    </div>
    </div>

  <p class="info">Use the chart type dropdown to explore different data visualizations of sales performance.</p>
</main>


<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chartjs-chart-funnel@4.0.0/build/index.umd.min.js"></script>

<script>
const chartData = {
  labels: ['Today', 'This Week', 'This Month', 'This Year'],
  data: [<?= $totals['day'] ?>, <?= $totals['week'] ?>, <?= $totals['month'] ?>, <?= $totals['year'] ?>]
};

let chartInstance;

function renderSelectedChart() {
  const chartType = document.getElementById('chartType').value;
  const chartWrapper = document.getElementById('chartWrapper');
  chartWrapper.innerHTML = `<canvas id="salesChart" style="max-width: 100%;"></canvas>`;
  const ctx = document.getElementById('salesChart').getContext('2d');

  if (chartInstance) chartInstance.destroy();

  let config;

  switch (chartType) {
    case 'line':
      config = {
        type: 'line',
        data: {
          labels: chartData.labels,
          datasets: [{
            label: 'Sales (₱)',
            data: chartData.data,
            borderColor: '#007bff',
            backgroundColor: 'rgba(0,123,255,0.2)',
            fill: false,
            tension: 0.3
          }]
        }
      };
      break;

    case 'bar':
      config = {
        type: 'bar',
        data: {
          labels: chartData.labels,
          datasets: [{
            label: 'Sales (₱)',
            data: chartData.data,
            backgroundColor: ['#4e79a7', '#f28e2b', '#e15759', '#76b7b2']
          }]
        }
      };
      break;

    case 'area':
      config = {
        type: 'line',
        data: {
          labels: chartData.labels,
          datasets: [{
            label: 'Sales (₱)',
            data: chartData.data,
            backgroundColor: 'rgba(0, 200, 83, 0.3)',
            borderColor: '#00c853',
            fill: true,
            tension: 0.4
          }]
        }
      };
      break;

    case 'scatter':
      config = {
        type: 'scatter',
        data: {
          datasets: [{
            label: 'Sales Scatter',
            data: chartData.data.map((y, x) => ({ x, y })),
            backgroundColor: '#ff5722'
          }]
        },
        options: {
          scales: {
            x: { type: 'linear', position: 'bottom' },
            y: { beginAtZero: true }
          }
        }
      };
      break;



    case 'dashboard':
      renderDashboard();
      return;

    default:
      return;
  }

  chartInstance = new Chart(ctx, config);
}

function renderDashboard() {
  const chartWrapper = document.getElementById('chartWrapper');
  chartWrapper.innerHTML = `
    <div style="display: flex; flex-wrap: wrap; justify-content: center; gap: 20px;">
      <canvas id="chart1" style="max-width: 45%;"></canvas>
      <canvas id="chart2" style="max-width: 45%;"></canvas>
    </div>
  `;

  const ctx1 = document.getElementById('chart1').getContext('2d');
  const ctx2 = document.getElementById('chart2').getContext('2d');

  new Chart(ctx1, {
    type: 'bar',
    data: {
      labels: chartData.labels,
      datasets: [{
        label: 'Sales (₱)',
        data: chartData.data,
        backgroundColor: '#673ab7'
      }]
    }
  });

  new Chart(ctx2, {
    type: 'line',
    data: {
      labels: chartData.labels,
      datasets: [{
        label: 'Sales (₱)',
        data: chartData.data,
        borderColor: '#e91e63',
        fill: false
      }]
    }
  });
}

renderSelectedChart();
</script>


</body>
</html>
