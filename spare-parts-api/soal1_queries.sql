-- ============================================
-- SOAL 1: Query Database (30%)
-- ============================================

-- ============================================
-- BASIC QUERY (15 poin)
-- ============================================
-- Menampilkan semua spare parts yang stoknya KURANG DARI atau SAMA DENGAN minimum stock,
-- diurutkan berdasarkan tingkat kekritisannya (stok terendah duluan).
-- Menampilkan: part_code, part_name, current_stock, minimum_stock, dan stock_deficit

SELECT 
    part_code,
    part_name,
    current_stock,
    minimum_stock,
    (minimum_stock - current_stock) AS stock_deficit
FROM 
    spare_parts
WHERE 
    current_stock <= minimum_stock
ORDER BY 
    current_stock ASC,
    stock_deficit DESC;


-- ============================================
-- INTERMEDIATE QUERY dengan JOIN dan AGGREGATION (15 poin)
-- ============================================
-- Menampilkan total penggunaan setiap spare part dalam 30 hari terakhir,
-- beserta informasi spare part tersebut.
-- Hasil menampilkan: part_code, part_name, total_usage_30_days, 
-- average_usage_per_day, last_usage_date, current_stock.
-- Hanya tampilkan spare parts yang pernah digunakan dalam 30 hari terakhir,
-- dan urutkan dari yang paling sering digunakan.

SELECT 
    sp.part_code,
    sp.part_name,
    SUM(spu.quantity_used) AS total_usage_30_days,
    ROUND(SUM(spu.quantity_used) / 30.0, 2) AS average_usage_per_day,
    MAX(spu.usage_date) AS last_usage_date,
    sp.current_stock
FROM 
    spare_parts sp
INNER JOIN 
    spare_part_usage spu ON sp.id = spu.spare_part_id
WHERE 
    spu.usage_date >= DATE_SUB(NOW(), INTERVAL 30 DAY)
GROUP BY 
    sp.id, sp.part_code, sp.part_name, sp.current_stock
ORDER BY 
    total_usage_30_days DESC;
