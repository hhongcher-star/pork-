-- Initial demonstration catalogue. Prices must be reviewed before real orders.
-- Existing categories and products with the same slug are left unchanged.
INSERT IGNORE INTO categories (name_zh, slug) VALUES
('鲜猪肉类','fresh-pork'),('猪骨类','bones'),('猪油及副产品','fat-offal'),('冷冻鸡肉','chicken'),('各类冷冻食品','frozen');
INSERT INTO products (category_id, slug, name_zh, description, image_path, price_per_kg, active)
SELECT c.id, s.slug, s.name_zh, s.description, s.image_path, s.price, 1
FROM (
 SELECT 'fresh-pork' AS category, 'hind-leg' AS slug, '无皮后腿肉' AS name_zh, '精选鲜肉，适合多种烹调' AS description, 'hind-leg-generated.jpg' AS image_path, 23.00 AS price
 UNION ALL SELECT 'fresh-pork','shoulder','无皮梅头肉','肉质鲜嫩，适合餐饮采购','pork-shoulder-photo',26.00
 UNION ALL SELECT 'fresh-pork','sliced-pork','新鲜肉片','便捷备料，满足日常所需','sliced.jpg',25.00
 UNION ALL SELECT 'fresh-pork','trimmings','肉头','适合多种餐饮备料需求','pork-trimmings-generated.jpg',18.00
 UNION ALL SELECT 'fat-offal','pork-fat','猪油','适合加工及烹调使用','pork-fat-photo',9.00
 UNION ALL SELECT 'fresh-pork','minced-pork','肉碎','多用途食材，适合批量采购','minced.jpg',22.00
 UNION ALL SELECT 'bones','pork-bones','猪大骨','适合熬汤和餐饮备料','bones.jpg',15.00
 UNION ALL SELECT 'chicken','chicken-breast','冷冻鸡胸','冷冻储存，方便采购','chicken-breast-photo',16.00
 UNION ALL SELECT 'frozen','frozen-food','各类冷冻食品','多种冷冻食材，欢迎选购','frozen-assortment-generated.jpg',18.00
) s JOIN categories c ON c.slug = s.category
WHERE NOT EXISTS (SELECT 1 FROM products p WHERE p.slug = s.slug);
