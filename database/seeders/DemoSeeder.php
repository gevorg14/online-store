<?php
namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $items=[
            ['MUG-01','Everyday ceramic mug','Home','A warm cup, a slow morning. A comfortable 350 ml ceramic mug with a soft matte finish.',1800,24,'mug',true],
            ['BAG-01','City daypack','Everyday','Lightweight canvas, a padded laptop pocket and room for your daily essentials. 18 litre capacity.',4900,12,'bag',true],
            ['LIGHT-01','Sunday desk lamp','Home','A compact reading light with a warm glow and an adjustable shade. Made for your favourite corner.',3900,8,'lamp',true],
            ['AUDIO-01','Wireless headphones','Tech','Comfortable over-ear headphones for work, walks and your daily playlist. USB-C charging cable included.',6500,15,'audio',true],
            ['BOTTLE-01','Daily water bottle','Everyday','A reusable 600 ml bottle with a screw cap. Easy to carry, easy to refill.',2200,30,'bottle',false],
            ['NOTES-01','Pocket notebook set','Everyday','Three small notebooks for lists, ideas and things you want to remember. 64 ruled pages each.',1200,35,'notebook',false],
            ['MUG-02','Espresso cup pair','Home','Two small ceramic cups for your morning espresso. Each cup holds 90 ml.',2400,10,'mug',false],
            ['BAG-02','Weekend tote','Everyday','A roomy cotton tote with sturdy handles and an inside pocket. Ready for market mornings.',2900,0,'bag',false],
        ];
        foreach ($items as [$sku,$name,$category,$description,$price,$stock,$illustration,$featured]) {
            Product::firstOrCreate(['sku'=>$sku],compact('name','category','description','price','stock','illustration','featured'));
        }
    }
}
