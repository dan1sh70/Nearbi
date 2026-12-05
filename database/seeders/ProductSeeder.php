<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $categories = Category::pluck('id', 'slug');
        $brands = Brand::pluck('id', 'slug');

        $products = [
            // Dairy & Butter
            ['Amul Butter', '500g', 'dairy-butter', 'amul', '8901262010016', ['dairy', 'butter', 'breakfast'], 'Pasteurized salted table butter 500g pack.'],
            ['Amul Butter', '100g', 'dairy-butter', 'amul', '8901262010023', ['dairy', 'butter'], 'Pasteurized salted table butter 100g pack.'],
            ['Amul Taaza Toned Milk', '1L', 'dairy-butter', 'amul', '8901262010030', ['milk', 'dairy'], 'UHT treated toned milk 1 litre tetrapack.'],
            ['Amul Cheese Slices', '200g', 'dairy-butter', 'amul', '8901262010047', ['cheese', 'dairy'], 'Processed cheese slices 10 slices pack.'],
            ['Mother Dairy Curd', '400g', 'dairy-butter', 'mother-dairy', '8901648010011', ['curd', 'dahi', 'dairy'], 'Fresh classic dahi cup 400g.'],
            ['Mother Dairy Paneer', '200g', 'dairy-butter', 'mother-dairy', '8901648010028', ['paneer', 'dairy'], 'Fresh malai paneer 200g vacuum pack.'],
            ['Britannia Cheese Block', '200g', 'dairy-butter', 'britannia', '8901063010017', ['cheese', 'dairy'], 'Cheddar processed cheese block.'],
            ['Nestle Milkmaid', '380g', 'dairy-butter', 'nestle', '8901058010015', ['condensed milk', 'dessert'], 'Sweetened condensed milk tin.'],

            // Rice & Grains
            ['Aashirvaad Shudh Chakki Atta', '5kg', 'rice-grains', 'itc-aashirvaad', '8901725010010', ['atta', 'flour', 'wheat'], '100% whole wheat flour 5kg bag.'],
            ['Aashirvaad Select Sharbati Atta', '5kg', 'rice-grains', 'itc-aashirvaad', '8901725010027', ['atta', 'flour'], 'Premium MP Sharbati wheat atta.'],
            ['Tata Sampann Toor Dal', '1kg', 'rice-grains', 'tata', '8904043010012', ['dal', 'lentils', 'pulses'], 'Unpolished toor dal 1kg pouch.'],
            ['Tata Sampann Moong Dal', '1kg', 'rice-grains', 'tata', '8904043010029', ['dal', 'lentils'], 'Unpolished yellow moong dal 1kg.'],
            ['Tata Salt Iodized', '1kg', 'rice-grains', 'tata', '8904043010036', ['salt', 'cooking'], 'Vacuum evaporated iodized salt 1kg.'],
            ['Amul Pure Ghee', '1L', 'cooking-oil-ghee', 'amul', '8901262010054', ['ghee', 'cooking'], 'Pure cow milk ghee 1L tin.'],
            ['Tata Sampann Groundnut Oil', '1L', 'cooking-oil-ghee', 'tata', '8904043010043', ['oil', 'cooking'], 'Cold pressed groundnut cooking oil.'],

            // Snacks & Biscuits
            ['Parle-G Gold Biscuits', '250g', 'snacks-biscuits', 'parle', '8901719010019', ['biscuits', 'snacks'], 'Classic glucose biscuits family pack.'],
            ['Britannia Good Day Cashew', '200g', 'snacks-biscuits', 'britannia', '8901063010024', ['biscuits', 'cookies'], 'Butter cashew cookies 200g.'],
            ['Britannia Marie Gold', '250g', 'snacks-biscuits', 'britannia', '8901063010031', ['biscuits', 'tea time'], 'Light crispy marie biscuits.'],
            ['Maggi 2-Minute Masala Noodles', '280g', 'snacks-biscuits', 'nestle', '8901058010022', ['noodles', 'instant', 'maggi'], '4-pack masala instant noodles.'],
            ['Haldiram Aloo Bhujia', '400g', 'snacks-biscuits', 'haldiram', '8904063010018', ['namkeen', 'snacks'], 'Crispy spiced potato sev namkeen.'],
            ['Haldiram Moong Dal', '200g', 'snacks-biscuits', 'haldiram', '8904063010025', ['namkeen', 'snacks'], 'Salted fried split green gram snack.'],
            ['Parle Monaco Salted Biscuits', '200g', 'snacks-biscuits', 'parle', '8901719010026', ['biscuits', 'salted'], 'Light crispy salted crackers.'],

            // Pharmacy & Health
            ['Paracetamol 500mg Tablets', '15 tablets', 'pain-fever', 'cipla', '8901234010011', ['paracetamol', 'fever', 'pain', 'medicine'], 'Paracetamol IP 500mg antipyretic and analgesic strip.'],
            ['Dolo 650mg Tablets', '15 tablets', 'pain-fever', 'sun-pharma', '8901234010028', ['paracetamol', 'dolo', 'fever'], 'Paracetamol 650mg tablets for fever and body ache.'],
            ['Crocin Advance 500mg', '20 tablets', 'pain-fever', 'gsk', '8901571010013', ['crocin', 'paracetamol', 'fever'], 'Fast-release paracetamol tablets.'],
            ['Volini Pain Relief Spray', '60g', 'pain-fever', 'sun-pharma', '8901234010035', ['pain spray', 'muscle'], 'Diclofenac topical pain relief spray.'],
            ['Dabur Honitus Cough Syrup', '100ml', 'cold-cough', 'dabur', '8901207010019', ['cough', 'syrup', 'ayurvedic'], 'Herbal honey-based cough relief syrup.'],
            ['Otrivin Oxy Fast Relief Nasal Spray', '10ml', 'cold-cough', 'gsk', '8901571010020', ['nasal spray', 'cold'], 'Fast relief from blocked nose.'],
            ['Dettol Antiseptic Liquid', '250ml', 'first-aid', 'dettol', '8901396010016', ['antiseptic', 'first aid'], 'Chloroxylenol antiseptic disinfectant liquid.'],
            ['Dettol Adhesive Bandages', '20 strips', 'first-aid', 'dettol', '8901396010023', ['bandage', 'first aid'], 'Washproof antiseptic adhesive strips.'],
            ['Cipla Becozym C Forte', '20 tablets', 'vitamins-supplements', 'cipla', '8901234010042', ['vitamin', 'b-complex'], 'Vitamin B-complex with Vitamin C tablets.'],
            ['Dabur Chyawanprash', '500g', 'vitamins-supplements', 'dabur', '8901207010026', ['immunity', 'ayurvedic'], 'Ayurvedic immunity booster paste.'],

            // Electronics & Accessories
            ['Anker USB-C to USB-C Cable', '1m', 'cables-chargers', 'anker', '0848061010015', ['usb-c', 'cable', 'charger', 'type-c'], 'Braided 60W fast charging USB-C cable 1m.'],
            ['boAt Type-C Braided Cable', '1.5m', 'cables-chargers', 'boat', '8904130010011', ['usb-c', 'cable', 'fast charge'], '1.5m tangle-free USB-A to USB-C cable.'],
            ['Samsung 25W USB-C Fast Charger', '1 unit', 'cables-chargers', 'samsung', '8806090010018', ['charger', 'adapter', 'usb-c'], 'Original 25W PD super fast wall adapter.'],
            ['Anker 20W Nano Charger', '1 unit', 'cables-chargers', 'anker', '0848061010022', ['charger', 'usb-c', 'adapter'], 'Compact 20W USB-C Power Delivery charger.'],
            ['boAt BassHeads 100 Wired Earphones', '1 unit', 'audio-earphones', 'boat', '8904130010028', ['earphones', 'audio', '3.5mm'], 'In-ear wired earphones with mic.'],
            ['boAt Airdopes 141 TWS', '1 unit', 'audio-earphones', 'boat', '8904130010035', ['earbuds', 'bluetooth', 'tws'], 'True wireless earbuds with 42H playback.'],
            ['Anker PowerCore 10000mAh Power Bank', '1 unit', 'power-banks', 'anker', '0848061010039', ['powerbank', 'battery', 'usb-c'], 'Ultra-compact 10000mAh portable charger.'],
            ['Duracell AA Alkaline Batteries', 'Pack of 4', 'batteries-bulbs', 'duracell', '5000394010017', ['battery', 'aa', 'cells'], 'Long-lasting AA alkaline batteries.'],
            ['Philips 9W LED Bulb Cool Daylight', '1 unit', 'batteries-bulbs', 'philips', '8718696010014', ['led', 'bulb', 'light'], 'B22 base 9W energy-saving LED bulb.'],

            // Personal Care
            ['Colgate Strong Teeth Toothpaste', '200g', 'oral-care', 'colgate', '8901314010012', ['toothpaste', 'oral care'], 'Calcium boost anticavity toothpaste 200g.'],
            ['Colgate ZigZag Toothbrush', 'Pack of 3', 'oral-care', 'colgate', '8901314010029', ['toothbrush', 'oral care'], 'Medium bristle multi-angle toothbrush.'],
            ['Dettol Original Bathing Soap', '4x125g', 'bath-body', 'dettol', '8901396010030', ['soap', 'bath'], 'Antibacterial bathing soap multipack.'],
            ['Dabur Red Toothpaste', '200g', 'oral-care', 'dabur', '8901207010033', ['toothpaste', 'ayurvedic'], 'Ayurvedic clove and mint toothpaste.'],
            ['Dabur Amla Hair Oil', '275ml', 'hair-care', 'dabur', '8901207010040', ['hair oil', 'amla'], 'Nourishing amla hair oil bottle.'],

            // Beverages
            ['Tata Tea Gold', '500g', 'tea-coffee', 'tata', '8904043010050', ['tea', 'chai'], 'Assam CTC and 15% long leaf tea blend.'],
            ['Nescafe Classic Instant Coffee', '100g', 'tea-coffee', 'nestle', '8901058010039', ['coffee', 'nescafe'], '100% pure instant coffee jar.'],
            ['Coca-Cola Zero Sugar', '750ml', 'soft-drinks-juices', 'coca-cola', '5449000010011', ['cola', 'cold drink', 'soda'], 'Zero sugar sparkling beverage bottle.'],
            ['Coca-Cola Original Taste', '1.25L', 'soft-drinks-juices', 'coca-cola', '5449000010028', ['cola', 'cold drink'], 'Classic refreshing cola PET bottle.'],

            // Household & Cleaning
            ['Surf Excel Easy Wash Detergent', '1kg', 'detergents-dishwash', 'surf-excel', '8901030010019', ['detergent', 'washing powder'], 'Stain removal laundry detergent powder.'],
            ['Surf Excel Matic Liquid Top Load', '1L', 'detergents-dishwash', 'surf-excel', '8901030010026', ['liquid detergent', 'laundry'], 'Top-load washing machine liquid detergent.'],
            ['Dettol Disinfectant Floor Cleaner', '500ml', 'disinfectants', 'dettol', '8901396010047', ['floor cleaner', 'disinfectant'], 'Pine fresh surface disinfectant cleaner.'],

            // Stationery & Office
            ['Classmate Long Notebook Single Line', '172 pages', 'notebooks-pens', 'classmate', '8901725010034', ['notebook', 'stationery'], 'A4 ruled spiral/softbound notebook.'],
            ['Classmate Octane Gel Pen Blue', 'Pack of 5', 'notebooks-pens', 'classmate', '8901725010041', ['pen', 'gel pen', 'stationery'], 'Smooth waterproof blue gel pens.'],

            // Baby & Pet Care
            ['Pampers Active Baby Diapers Medium', '42 count', 'baby-diapers-wipes', 'pampers', '4902430010015', ['diapers', 'baby'], 'Overnight dryness taped diapers M (7-12kg).'],
            ['Pampers Aloe Baby Wipes', '72 wipes', 'baby-diapers-wipes', 'pampers', '4902430010022', ['wipes', 'baby'], 'Gentle alcohol-free baby cleansing wipes.'],
            ['Pedigree Adult Chicken & Veg', '1.2kg', 'pet-food', 'pedigree', '8906002010014', ['dog food', 'pet'], 'Complete nutrition dry dog food.'],
        ];

        Product::withoutSyncingToSearch(function () use ($products, $categories, $brands) {
            foreach ($products as [$name, $unit, $catSlug, $brandSlug, $barcode, $tags, $desc]) {
                $fullSlug = Str::slug("{$name}-{$unit}");
                Product::updateOrCreate(
                    ['slug' => $fullSlug],
                    [
                        'category_id' => $categories[$catSlug] ?? $categories->first(),
                        'brand_id' => $brands[$brandSlug] ?? null,
                        'name' => $name,
                        'unit' => $unit,
                        'barcode' => $barcode,
                        'tags' => $tags,
                        'description' => $desc,
                        'images' => ["https://placehold.co/400x400?text=" . urlencode($name)],
                        'is_active' => true,
                        'is_verified' => true,
                    ]
                );
            }
        });
    }
}
