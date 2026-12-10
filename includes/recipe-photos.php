<?php
declare(strict_types=1);

/** Real, openly licensed example photographs; owner-uploaded images take priority. */
function recipe_web_photo(string $name): ?array {
    // File name, creator, licence. Sources and licence links are shown with each image.
    $photos = [
        '家常炒肉' => ['Stir-fried kale vegetable with crispy pork.jpg', 'Boonlert Aroonpiboon', 'CC0 1.0'],
        '卤肉' => ['BraisedPorkBelly.JPG', 'David', 'Public Domain'],
        '炖肉' => ['Pork stew (1028149090).jpg', 'Father.Jack', 'CC BY 2.0'],
        '叉烧' => ['Char siu pieces.jpg', 'Michael', 'CC0 1.0'],
        '煎肉' => ['Pork-steak-01.jpg', 'Daniel Panev', 'CC BY-SA 2.0'],
        '烤肉' => ['Roast pork slices.jpg', 'Michael', 'CC0 1.0'],
        '火锅' => ['Hot pot with meat.jpg', 'Hrixson', 'CC0 1.0'],
        '姜葱炒肉' => ['Ginger-grilled-pork.jpg', '些細な日常', 'CC BY-SA 4.0'],
        '肉片汤' => ['Pork soup.jpg', 'ProjectManhattan', 'CC BY-SA 3.0'],
        '肉酱' => ['04668 Polish spaghetti pasta with sauce made of pork meat, tomatoes, garlic and olive.JPG', 'Silar', 'CC BY-SA 3.0'],
        '肉饼' => ['Pork Patty with Fried Rice.jpg', 'Ceeseven', 'CC BY-SA 4.0'],
        '炒肉' => ['Stir-fried kale vegetable with crispy pork.jpg', 'Boonlert Aroonpiboon', 'CC0 1.0'],
        '熬猪油' => ['Frying the pork part that produces lard o1.jpg', 'Ssemmanda will', 'CC BY-SA 4.0'],
        '猪油渣' => ['Pork crackling 02.jpg', 'Athikhun.suw', 'CC BY-SA 4.0'],
        '拌饭' => ['豬油攪飯配滷卵.jpg', 'Ianbu', 'CC BY-SA 4.0'],
        '肉丸' => ['蒸猪肉丸子.jpg', 'Suginami', 'CC0 1.0'],
        '肉碎豆腐' => ['Tofu stew, pork.jpg', 'stu_spivack', 'CC BY-SA 2.0'],
        '玉米骨汤' => ['Chinese watercress soup with sweet corn and pork.jpg', 'Phoebe', 'CC BY 2.0'],
        '莲藕骨汤' => ['Lotus Root Soup.jpg', 'Zheng Zhou', 'CC BY-SA 4.0'],
        '药材汤' => ['Bak kut teh.jpg', 'Elizetang', 'Public Domain'],
        '香煎鸡胸' => ['Pan grilled chicken Breast.jpg', 'Sarkar Sayantan', 'CC BY-SA 4.0'],
        '鸡肉沙拉' => ['Grilled Chicken Vegetable Salad.jpg', 'BOSTON66', 'CC BY-SA 4.0'],
        '鸡肉炒菜' => ['Chicken stir fry.jpg', 'Jon Sullivan', 'Public Domain'],
        '火锅配料' => ['Bakso ikan in soup.JPG', 'Midori', 'CC BY-SA 3.0'],
        '汤面配料' => ['Fishball noodle soup.jpg', 'Misaochan2', 'CC BY 4.0'],
    ];
    if (!isset($photos[$name])) { return null; }
    [$filename, $author, $license] = $photos[$name];
    $filename = str_replace(' ', '_', $filename);
    $hash = md5($filename);
    $encoded = rawurlencode($filename);
    $licenseUrls = [
        'CC0 1.0' => 'https://creativecommons.org/publicdomain/zero/1.0/',
        'Public Domain' => 'https://creativecommons.org/publicdomain/mark/1.0/',
        'CC BY 2.0' => 'https://creativecommons.org/licenses/by/2.0/',
        'CC BY 4.0' => 'https://creativecommons.org/licenses/by/4.0/',
        'CC BY-SA 2.0' => 'https://creativecommons.org/licenses/by-sa/2.0/',
        'CC BY-SA 3.0' => 'https://creativecommons.org/licenses/by-sa/3.0/',
        'CC BY-SA 4.0' => 'https://creativecommons.org/licenses/by-sa/4.0/',
    ];
    return [
        'image' => 'https://upload.wikimedia.org/wikipedia/commons/thumb/' . $hash[0] . '/' . substr($hash, 0, 2) . '/' . $encoded . '/400px-' . $encoded,
        'author' => $author,
        'source' => 'https://commons.wikimedia.org/wiki/File:' . $encoded,
        'license' => $license,
        'license_url' => $licenseUrls[$license],
    ];
}
