-- Development catalog. Run after web_shop.sql.
SET NAMES utf8mb4;
START TRANSACTION;
SET @fresh = NOT EXISTS (SELECT 1 FROM Suppliers WHERE email='market@example.test');
INSERT INTO Suppliers(name,email) SELECT '日日農場','market@example.test' WHERE @fresh;
SET @supplier = LAST_INSERT_ID();
INSERT INTO Categories(name,sort_order) SELECT '新鮮水果',1 WHERE @fresh;
SET @fruit = LAST_INSERT_ID();
INSERT INTO Categories(name,sort_order) SELECT '當季蔬菜',2 WHERE @fresh;
SET @veg = LAST_INSERT_ID();
INSERT INTO Categories(parent_id,name,sort_order) SELECT @fruit,'鮮果',0 WHERE @fresh;
SET @c0 = LAST_INSERT_ID();
INSERT INTO Categories(parent_id,name,sort_order) SELECT @fruit,'莓果',1 WHERE @fresh;
SET @c1 = LAST_INSERT_ID();
INSERT INTO Categories(parent_id,name,sort_order) SELECT @c0,'柑橘',2 WHERE @fresh;
SET @c2 = LAST_INSERT_ID();
INSERT INTO Categories(parent_id,name,sort_order) SELECT @veg,'果菜',3 WHERE @fresh;
SET @c3 = LAST_INSERT_ID();
INSERT INTO Categories(parent_id,name,sort_order) SELECT @veg,'根莖花菜',4 WHERE @fresh;
SET @c4 = LAST_INSERT_ID();
CREATE TEMPORARY TABLE demo_items (id INT, cat INT, title VARCHAR(80), details TEXT, photo VARCHAR(60), price INT);
INSERT INTO demo_items VALUES
(1,@c2,'柳橙','酸甜多汁，對切後直接榨汁，或切片加入氣泡水。','fruite-item-1.jpg',85),
(2,@c1,'紅覆盆莓','果香濃郁，帶自然酸味，適合搭配優格與燕麥。','fruite-item-2.jpg',180),
(3,@c0,'香甜香蕉','室溫放至表皮出現小斑點，打成果昔更香甜。','fruite-item-3.jpg',65),
(4,@c0,'金黃杏桃','沿果核剖半，搭配乳酪或烤成水果塔。','fruite-item-4.jpg',155),
(5,@c0,'青葡萄','果肉清脆，冷藏後洗淨，適合做成水果沙拉。','fruite-item-5.jpg',210),
(6,@c0,'脆甜蘋果','切片後淋少許檸檬汁，搭配堅果做成沙拉。','fruite-item-6.jpg',110),
(7,@c3,'牛番茄','果肉厚實多汁，適合煮湯或慢燉成紅醬。','vegetable-item-1.jpg',75),
(8,@c4,'青花菜','分成小朵汆燙，拌入蒜末和橄欖油。','vegetable-item-2.jpg',59),
(9,@c3,'紅甜椒','清甜爽口，切條生食或入烤箱烘烤。','vegetable-item-4.jpg',90),
(10,@c4,'馬鈴薯','口感綿密，適合製作薯泥或燉煮咖哩。','vegetable-item-5.jpg',49);
INSERT INTO Products(category_id,supplier_id,name,description,status)
SELECT cat,@supplier,title,details,'ON_SHELF' FROM demo_items WHERE @fresh ORDER BY id;
INSERT INTO ProductImages(product_id,image_url,sort_order)
SELECT product_id,CONCAT('template/Fruitables/img/',photo),0 FROM Products JOIN demo_items ON name=title WHERE @fresh AND supplier_id=@supplier;
INSERT INTO ProductImages(product_id,image_url,sort_order)
SELECT product_id,'template/Fruitables/img/baner-1.png',1 FROM Products WHERE @fresh AND supplier_id=@supplier AND name='脆甜蘋果';
INSERT INTO ProductSKUs(product_id,sku_code,spec_data,price,cost_price,stock_quantity)
SELECT product_id,CONCAT('MARKET-',id,'-',packs),JSON_OBJECT('包裝',IF(packs=1,'250g','500g')),
price*packs-(packs-1)*10,price*packs*0.6,IF(id=2 AND packs=2,0,12 DIV packs)
FROM Products JOIN demo_items ON name=title CROSS JOIN (SELECT 1 packs UNION ALL SELECT 2) sizes
WHERE @fresh AND supplier_id=@supplier;
DROP TEMPORARY TABLE demo_items;
COMMIT;
