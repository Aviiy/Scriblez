<?php
require_once '../config/config.php';

if (!isAdmin()) {
    redirect('admin/login.php');
}

// Date range filter
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-01'); // First day of current month
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-d'); // Today

$db = new Database();

// Sales Overview
$db->query('SELECT 
           COUNT(*) as total_orders,
           COALESCE(SUM(CASE WHEN payment_status = "paid" THEN total_amount END), 0) as total_revenue,
           COALESCE(AVG(CASE WHEN payment_status = "paid" THEN total_amount END), 0) as avg_order_value,
           COUNT(CASE WHEN payment_status = "paid" THEN 1 END) as paid_orders,
           COUNT(CASE WHEN order_status = "cancelled" THEN 1 END) as cancelled_orders
           FROM orders 
           WHERE DATE(created_at) BETWEEN :start_date AND :end_date');
$db->bind(':start_date', $start_date);
$db->bind(':end_date', $end_date);
$sales_overview = $db->single();

// Daily sales for chart
$db->query('SELECT 
           DATE(created_at) as date,
           COUNT(*) as orders,
           COALESCE(SUM(CASE WHEN payment_status = "paid" THEN total_amount END), 0) as revenue
           FROM orders 
           WHERE DATE(created_at) BETWEEN :start_date AND :end_date
           GROUP BY DATE(created_at)
           ORDER BY DATE(created_at)');
$db->bind(':start_date', $start_date);
$db->bind(':end_date', $end_date);
$daily_sales = $db->resultset();

// Top selling products
$db->query('SELECT 
           p.name,
           p.price,
           SUM(oi.quantity) as total_sold,
           SUM(oi.quantity * oi.price) as total_revenue
           FROM order_items oi
           JOIN products p ON oi.product_id = p.id
           JOIN orders o ON oi.order_id = o.id
           WHERE DATE(o.created_at) BETWEEN :start_date AND :end_date
           AND o.payment_status = "paid"
           GROUP BY oi.product_id
           ORDER BY total_sold DESC
           LIMIT 10');
$db->bind(':start_date', $start_date);
$db->bind(':end_date', $end_date);
$top_products = $db->resultset();

// Category performance
$db->query('SELECT 
           c.name as category_name,
           COUNT(DISTINCT o.id) as orders,
           SUM(oi.quantity) as items_sold,
           SUM(oi.quantity * oi.price) as revenue
           FROM order_items oi
           JOIN products p ON oi.product_id = p.id
           JOIN categories c ON p.category_id = c.id
           JOIN orders o ON oi.order_id = o.id
           WHERE DATE(o.created_at) BETWEEN :start_date AND :end_date
           AND o.payment_status = "paid"
           GROUP BY c.id
           ORDER BY revenue DESC');
$db->bind(':start_date', $start_date);
$db->bind(':end_date', $end_date);
$category_performance = $db->resultset();

// Customer insights
$db->query('SELECT 
           COUNT(DISTINCT user_id) as total_customers,
           COUNT(DISTINCT CASE WHEN DATE(created_at) BETWEEN :start_date AND :end_date THEN user_id END) as active_customers,
           COUNT(CASE WHEN user_id IN (
               SELECT user_id FROM orders 
               GROUP BY user_id 
               HAVING COUNT(*) > 1
           ) THEN 1 END) as repeat_customers
           FROM orders');
$db->bind(':start_date', $start_date);
$db->bind(':end_date', $end_date);
$customer_insights = $db->single();

// Payment method breakdown
$db->query('SELECT 
           payment_method,
           COUNT(*) as orders,
           SUM(total_amount) as revenue
           FROM orders 
           WHERE DATE(created_at) BETWEEN :start_date AND :end_date
           AND payment_status = "paid"
           GROUP BY payment_method
           ORDER BY revenue DESC');
$db->bind(':start_date', $start_date);
$db->bind(':end_date', $end_date);
$payment_methods = $db->resultset();

// Recent activity
$db->query('SELECT 
           o.order_number,
           u.name as customer_name,
           o.total_amount,
           o.order_status,
           o.created_at
           FROM orders o
           JOIN users u ON o.user_id = u.id
           WHERE DATE(o.created_at) BETWEEN :start_date AND :end_date
           ORDER BY o.created_at DESC
           LIMIT 10');
$db->bind(':start_date', $start_date);
$db->bind(':end_date', $end_date);
$recent_orders = $db->resultset();

$pageTitle = 'Reports & Analytics - Admin Panel';
include 'includes/admin_header.php';
?>

<div class="container-fluid">
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">Reports & Analytics</h1>
        <button class="btn btn-primary" onclick="window.print()">
            <i class="fas fa-print"></i> Print Report
        </button>
    </div>

    <!-- Date Range Filter -->
    <div class="card shadow mb-4">
        <div class="card-body">
            <form method="GET" class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label class="form-label">Start Date</label>
                    <input type="date" class="form-control" name="start_date" value="<?php echo $start_date; ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label">End Date</label>
                    <input type="date" class="form-control" name="end_date" value="<?php echo $end_date; ?>">
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary w-100">Filter</button>
                </div>
                <div class="col-md-4">
                    <div class="text-muted">
                        <small>Showing data from <?php echo date('M j, Y', strtotime($start_date)); ?> to <?php echo date('M j, Y', strtotime($end_date)); ?></small>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Sales Overview -->
    <div class="row mb-4">
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-primary shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                Total Revenue
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?php echo formatPrice($sales_overview->total_revenue); ?>
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-rupee-sign fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-success shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                Total Orders
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?php echo $sales_overview->total_orders; ?>
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-shopping-cart fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-info shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-info text-uppercase mb-1">
                                Average Order Value
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?php echo formatPrice($sales_overview->avg_order_value); ?>
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-chart-line fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-warning shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">
                                Conversion Rate
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?php 
                                $conversion_rate = $sales_overview->total_orders > 0 ? 
                                    round(($sales_overview->paid_orders / $sales_overview->total_orders) * 100, 1) : 0;
                                echo $conversion_rate . '%';
                                ?>
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-percentage fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- Top Products -->
        <div class="col-lg-6 mb-4">
            <div class="card shadow">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Top Selling Products</h6>
                </div>
                <div class="card-body">
                    <?php if (empty($top_products)): ?>
                        <p class="text-muted text-center">No sales data available</p>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-sm">
                                <thead>
                                    <tr>
                                        <th>Product</th>
                                        <th>Sold</th>
                                        <th>Revenue</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($top_products as $product): ?>
                                    <tr>
                                        <td><?php echo $product->name; ?></td>
                                        <td><?php echo $product->total_sold; ?></td>
                                        <td><?php echo formatPrice($product->total_revenue); ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Category Performance -->
        <div class="col-lg-6 mb-4">
            <div class="card shadow">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Category Performance</h6>
                </div>
                <div class="card-body">
                    <?php if (empty($category_performance)): ?>
                        <p class="text-muted text-center">No category data available</p>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-sm">
                                <thead>
                                    <tr>
                                        <th>Category</th>
                                        <th>Orders</th>
                                        <th>Items</th>
                                        <th>Revenue</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($category_performance as $category): ?>
                                    <tr>
                                        <td><?php echo $category->category_name; ?></td>
                                        <td><?php echo $category->orders; ?></td>
                                        <td><?php echo $category->items_sold; ?></td>
                                        <td><?php echo formatPrice($category->revenue); ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- Payment Methods -->
        <div class="col-lg-4 mb-4">
            <div class="card shadow">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Payment Methods</h6>
                </div>
                <div class="card-body">
                    <?php if (empty($payment_methods)): ?>
                        <p class="text-muted text-center">No payment data available</p>
                    <?php else: ?>
                        <?php foreach ($payment_methods as $method): ?>
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span><?php echo ucfirst(str_replace('_', ' ', $method->payment_method)); ?></span>
                            <div>
                                <span class="badge badge-primary"><?php echo $method->orders; ?></span>
                                <small class="text-muted"><?php echo formatPrice($method->revenue); ?></small>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Customer Insights -->
        <div class="col-lg-4 mb-4">
            <div class="card shadow">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Customer Insights</h6>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <div class="d-flex justify-content-between">
                            <span>Total Customers</span>
                            <strong><?php echo $customer_insights->total_customers; ?></strong>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <div class="d-flex justify-content-between">
                            <span>Active Customers</span>
                            <strong><?php echo $customer_insights->active_customers; ?></strong>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <div class="d-flex justify-content-between">
                            <span>Repeat Customers</span>
                            <strong><?php echo $customer_insights->repeat_customers; ?></strong>
                        </div>
                    </div>
                    
                    <div>
                        <div class="d-flex justify-content-between">
                            <span>Repeat Rate</span>
                            <strong>
                                <?php 
                                $repeat_rate = $customer_insights->total_customers > 0 ? 
                                    round(($customer_insights->repeat_customers / $customer_insights->total_customers) * 100, 1) : 0;
                                echo $repeat_rate . '%';
                                ?>
                            </strong>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent Orders -->
        <div class="col-lg-4 mb-4">
            <div class="card shadow">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Recent Orders</h6>
                </div>
                <div class="card-body">
                    <?php if (empty($recent_orders)): ?>
                        <p class="text-muted text-center">No recent orders</p>
                    <?php else: ?>
                        <?php foreach ($recent_orders as $order): ?>
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <div>
                                <strong><?php echo $order->order_number; ?></strong>
                                <br><small class="text-muted"><?php echo $order->customer_name; ?></small>
                            </div>
                            <div class="text-end">
                                <div><?php echo formatPrice($order->total_amount); ?></div>
                                <small class="text-muted"><?php echo date('M j', strtotime($order->created_at)); ?></small>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Daily Sales Chart -->
    <?php if (!empty($daily_sales)): ?>
    <div class="row">
        <div class="col-12">
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Daily Sales Trend</h6>
                </div>
                <div class="card-body">
                    <canvas id="salesChart" width="400" height="100"></canvas>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<?php if (!empty($daily_sales)): ?>
<script>
// Daily Sales Chart
const ctx = document.getElementById('salesChart').getContext('2d');
const salesChart = new Chart(ctx, {
    type: 'line',
    data: {
        labels: [<?php echo '"' . implode('","', array_map(function($item) { return date('M j', strtotime($item->date)); }, $daily_sales)) . '"'; ?>],
        datasets: [{
            label: 'Revenue (₹)',
            data: [<?php echo implode(',', array_map(function($item) { return $item->revenue; }, $daily_sales)); ?>],
            borderColor: 'rgb(75, 192, 192)',
            backgroundColor: 'rgba(75, 192, 192, 0.1)',
            tension: 0.1
        }, {
            label: 'Orders',
            data: [<?php echo implode(',', array_map(function($item) { return $item->orders; }, $daily_sales)); ?>],
            borderColor: 'rgb(255, 99, 132)',
            backgroundColor: 'rgba(255, 99, 132, 0.1)',
            tension: 0.1,
            yAxisID: 'y1'
        }]
    },
    options: {
        responsive: true,
        interaction: {
            mode: 'index',
            intersect: false,
        },
        scales: {
            y: {
                type: 'linear',
                display: true,
                position: 'left',
            },
            y1: {
                type: 'linear',
                display: true,
                position: 'right',
                grid: {
                    drawOnChartArea: false,
                },
            }
        }
    }
});
</script>
<?php endif; ?>

<?php include 'includes/admin_footer.php'; ?>
