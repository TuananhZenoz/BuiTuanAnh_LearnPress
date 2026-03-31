<?php
/**
 * Plugin Name: LearnPress Stats Dashboard
 * Plugin URI:  https://github.com/your-repo/lp-stats-addon
 * Description: Plugin hiển thị bảng thống kê dữ liệu LearnPress ngoài Dashboard và Frontend.
 * Version:     1.0.0
 * Author:      Tên của bạn
 * Text Domain: lp-stats-addon
 */

// Ngăn chặn truy cập trực tiếp vào file
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Hàm truy vấn dữ liệu thống kê từ LearnPress
 */
function lp_stats_get_data() {
    global $wpdb;

    // 1. Tổng số khóa học hiện có (Dựa trên post_type là 'lp_course' và trạng thái 'publish')
    $total_courses = wp_count_posts('lp_course')->publish;

    // Khởi tạo giá trị mặc định
    $total_enrolled = 0;
    $total_completed = 0;

    // Bảng lưu trữ dữ liệu học viên của LearnPress
    $table_name = $wpdb->prefix . 'learnpress_user_items';

    // Kiểm tra xem bảng có tồn tại không (phòng trường hợp LearnPress chưa kích hoạt)
    if ( $wpdb->get_var( "SHOW TABLES LIKE '$table_name'" ) == $table_name ) {
        
        // 2. Tổng số học viên đã đăng ký (Đếm số dòng có item_type = 'lp_course')
        $query_enrolled = "SELECT COUNT(user_item_id) FROM $table_name WHERE item_type = 'lp_course'";
        $total_enrolled = $wpdb->get_var( $query_enrolled );

        // 3. Số lượng khóa học đã được hoàn thành (Thêm điều kiện status = 'completed' hoặc 'finished')
        $query_completed = "SELECT COUNT(user_item_id) FROM $table_name WHERE item_type = 'lp_course' AND (status = 'completed' OR status = 'finished')";
        $total_completed = $wpdb->get_var( $query_completed );
    }

    return array(
        'courses'   => $total_courses ? $total_courses : 0,
        'enrolled'  => $total_enrolled ? $total_enrolled : 0,
        'completed' => $total_completed ? $total_completed : 0
    );
}

/**
 * Tạo Dashboard Widget trong trang quản trị Admin
 */
function lp_stats_add_dashboard_widget() {
    wp_add_dashboard_widget(
        'lp_stats_dashboard_widget', // ID của widget
        'Thống kê LearnPress (Custom)', // Tiêu đề widget
        'lp_stats_dashboard_widget_render' // Hàm hiển thị nội dung
    );
}
add_action( 'wp_dashboard_setup', 'lp_stats_add_dashboard_widget' );

// Giao diện hiển thị cho Dashboard Widget
function lp_stats_dashboard_widget_render() {
    $stats = lp_stats_get_data();
    echo '<ul style="font-size: 14px; line-height: 2;">';
    echo '<li><strong>Tổng số khóa học:</strong> ' . esc_html( $stats['courses'] ) . '</li>';
    echo '<li><strong>Tổng lượt đăng ký:</strong> ' . esc_html( $stats['enrolled'] ) . '</li>';
    echo '<li><strong>Khóa học đã hoàn thành:</strong> ' . esc_html( $stats['completed'] ) . '</li>';
    echo '</ul>';
}

/**
 * Tạo Shortcode hiển thị ngoài Frontend: [lp_total_stats]
 */
function lp_stats_shortcode_render() {
    $stats = lp_stats_get_data();
    
    // Sử dụng ob_start() để bắt nội dung HTML
    ob_start(); 
    ?>
    <div class="lp-stats-container" style="border: 2px solid #0073aa; padding: 20px; border-radius: 8px; max-width: 350px; background: #f9f9f9;">
        <h3 style="margin-top: 0; color: #0073aa;">Thống Kê Khóa Học</h3>
        <ul style="list-style-type: none; padding-left: 0; margin-bottom: 0;">
            <li style="margin-bottom: 10px;">📚 <strong>Tổng số khóa học:</strong> <?php echo esc_html( $stats['courses'] ); ?></li>
            <li style="margin-bottom: 10px;">👥 <strong>Tổng lượt đăng ký:</strong> <?php echo esc_html( $stats['enrolled'] ); ?></li>
            <li>🎓 <strong>Đã hoàn thành:</strong> <?php echo esc_html( $stats['completed'] ); ?></li>
        </ul>
    </div>
    <?php
    // Trả về nội dung HTML thay vì in ra trực tiếp (quy tắc chuẩn của Shortcode)
    return ob_get_clean(); 
}
add_shortcode( 'lp_total_stats', 'lp_stats_shortcode_render' );