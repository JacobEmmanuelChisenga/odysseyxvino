<?php

namespace Database\Seeders;

use App\Models\Chef;
use App\Models\ExperienceAddon;
use App\Models\Menu;
use App\Models\Package;
use App\Models\PackageCategory;
use App\Models\PackageItem;
use App\Models\Wine;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class PackageSeeder extends Seeder
{
    /** @var array<string, PackageCategory> */
    private array $categories = [];

    /** @var array<string, Chef> */
    private array $chefs = [];

    /** @var array<string, Menu> */
    private array $menus = [];

    /** @var array<string, ExperienceAddon> */
    private array $addons = [];

    public function run(): void
    {
        Package::query()->where('slug', 'romantic-dinner-experience')->delete();

        $this->seedCategories();
        $this->seedChefs();
        $this->seedMenus();
        $this->seedAddons();

        $this->seedWineDiscoveryBox();
        $this->seedWineAndCheeseEvening();
        $this->seedPrivateWineTasting();
        $this->seedRomanticDinnerForTwo();
        $this->seedPrivateDinnerExperience();
        $this->seedWeekendBrunchExperience();
        $this->seedBirthdayCelebration();
        $this->seedWineAndDinnerForFriends();
        $this->seedCorporateWineDinner();
        $this->seedPremiumWineAndDining();
    }

    private function seedCategories(): void
    {
        foreach ([
            ['name' => 'Wine', 'slug' => 'wine', 'description' => 'Curated wine boxes and bottles.'],
            ['name' => 'Food & Wine', 'slug' => 'food-wine', 'description' => 'Wine paired with food experiences.'],
            ['name' => 'Private Dining', 'slug' => 'private-dining', 'description' => 'Chef-led private dining at home.'],
            ['name' => 'Wine Tasting', 'slug' => 'wine-tasting', 'description' => 'Guided tastings and discovery.'],
            ['name' => 'Brunch', 'slug' => 'brunch', 'description' => 'Weekend brunch experiences.'],
            ['name' => 'Celebrations', 'slug' => 'celebrations', 'description' => 'Birthdays and special occasions.'],
            ['name' => 'Corporate', 'slug' => 'corporate', 'description' => 'Corporate events and dinners.'],
            ['name' => 'Luxury Experiences', 'slug' => 'luxury-experiences', 'description' => 'Premium high-end experiences.'],
        ] as $row) {
            $this->categories[$row['slug']] = PackageCategory::query()->updateOrCreate(
                ['slug' => $row['slug']],
                [
                    'name' => $row['name'],
                    'description' => $row['description'],
                    'status' => true,
                ],
            );
        }
    }

    private function seedChefs(): void
    {
        $demoNote = ' [Demo profile — fictional chef for development and testing.]';

        foreach ([
            [
                'name' => 'Chef James Banda',
                'bio' => 'Specialities: Steak, African, Continental. 8 years experience.'.$demoNote,
                'rating' => 4.80,
            ],
            [
                'name' => 'Chef Sarah Mwila',
                'bio' => 'Specialities: Italian, Seafood, Mediterranean.'.$demoNote,
                'rating' => 4.90,
            ],
            [
                'name' => 'Chef Michael Phiri',
                'bio' => 'Specialities: Grills, Zambian, Fusion.'.$demoNote,
                'rating' => 4.70,
            ],
            [
                'name' => 'Chef Natasha Tembo',
                'bio' => 'Specialities: Vegetarian, French, Continental.'.$demoNote,
                'rating' => 4.90,
            ],
            [
                'name' => 'Chef Daniel Zulu',
                'bio' => 'Specialities: BBQ, African, Contemporary.'.$demoNote,
                'rating' => 4.60,
            ],
        ] as $row) {
            $key = Str::slug($row['name']);
            $this->chefs[$key] = Chef::query()->updateOrCreate(
                ['name' => $row['name']],
                [
                    'bio' => $row['bio'],
                    'rating' => $row['rating'],
                    'status' => 'available',
                ],
            );

            if (blank($this->chefs[$key]->photo)) {
                $this->chefs[$key]->update([
                    'photo' => 'https://images.unsplash.com/photo-1577219491135-ce0305cf1b80?w=400&sig='.crc32($row['name']),
                ]);
            }
        }
    }

    private function seedMenus(): void
    {
        foreach ([
            [
                'slug' => 'steak-dinner',
                'name' => 'Steak Dinner',
                'description' => 'Classic steakhouse-style three-course dinner.',
                'starter' => 'Bruschetta',
                'main_course' => 'Grilled beef fillet, seasonal vegetables, roasted potatoes',
                'dessert' => 'Chocolate mousse',
            ],
            [
                'slug' => 'italian-dinner',
                'name' => 'Italian Dinner',
                'description' => 'Comfort Italian classics for private dining.',
                'starter' => 'Caprese salad',
                'main_course' => 'Beef ragu with fresh pasta',
                'dessert' => 'Tiramisu',
            ],
            [
                'slug' => 'seafood-dinner',
                'name' => 'Seafood Dinner',
                'description' => 'Fresh seafood three-course menu.',
                'starter' => 'Prawn cocktail',
                'main_course' => 'Pan-seared fish with lemon butter sauce and seasonal greens',
                'dessert' => 'Lemon posset',
            ],
            [
                'slug' => 'zambian-inspired-dinner',
                'name' => 'Zambian Inspired Dinner',
                'description' => 'Modern Zambian flavours with contemporary presentation.',
                'starter' => 'Sweet potato and peanut soup',
                'main_course' => 'Grilled tilapia with nshima and relish',
                'dessert' => 'Mango passion fruit parfait',
            ],
            [
                'slug' => 'vegetarian-dinner',
                'name' => 'Vegetarian Dinner',
                'description' => 'Plant-forward three-course menu.',
                'starter' => 'Roasted vegetable tart',
                'main_course' => 'Mushroom risotto with herb oil',
                'dessert' => 'Berry pavlova',
            ],
            [
                'slug' => 'weekend-brunch',
                'name' => 'Weekend Brunch',
                'description' => 'Relaxed brunch spread with fresh juices and coffee.',
                'starter' => 'Fresh fruit and yogurt parfait',
                'main_course' => 'Eggs Benedict, smoked salmon, avocado toast, pastries',
                'dessert' => 'Mini pancakes with maple syrup',
            ],
            [
                'slug' => 'five-course-tasting-menu',
                'name' => '5-Course Tasting Menu',
                'description' => 'Premium tasting menu with sommelier-style wine presentation.',
                'starter' => 'Amuse-bouche and oyster',
                'main_course' => 'Beef tenderloin, seasonal fish, and chef’s signature course',
                'dessert' => 'Chocolate fondant and petit fours',
            ],
        ] as $row) {
            $this->menus[$row['slug']] = Menu::query()->updateOrCreate(
                ['slug' => $row['slug']],
                [
                    'name' => $row['name'],
                    'description' => $row['description'],
                    'starter' => $row['starter'],
                    'main_course' => $row['main_course'],
                    'dessert' => $row['dessert'],
                    'status' => true,
                ],
            );
        }
    }

    private function seedAddons(): void
    {
        foreach ([
            ['name' => 'Flowers', 'price' => 250, 'description' => 'Fresh table flowers.'],
            ['name' => 'Celebration Cake', 'price' => 350, 'description' => 'Chocolate celebration cake.'],
            ['name' => 'Cheese Board', 'price' => 300, 'description' => 'Artisan cheese board.'],
            ['name' => 'Chocolate Box', 'price' => 250, 'description' => 'Premium assorted chocolates.'],
            ['name' => 'Premium Wine Pairing', 'price' => 500, 'description' => 'Upgrade to premium wine pairing.'],
            ['name' => 'Extra Bottle', 'price' => 450, 'description' => 'Additional bottle of wine.'],
            ['name' => 'Table Decoration', 'price' => 450, 'description' => 'Enhanced table styling and décor.'],
            ['name' => 'Extra Waiter', 'price' => 500, 'description' => 'Additional serving staff.'],
            ['name' => 'Photography', 'price' => 800, 'description' => 'Event photography session.'],
            ['name' => 'Premium Dessert', 'price' => 300, 'description' => 'Chef-crafted premium dessert.'],
        ] as $row) {
            $key = Str::slug($row['name']);
            $this->addons[$key] = ExperienceAddon::query()->updateOrCreate(
                ['name' => $row['name']],
                [
                    'description' => $row['description'],
                    'price' => $row['price'],
                    'status' => true,
                ],
            );
        }
    }

    private function seedWineDiscoveryBox(): void
    {
        $package = $this->upsertPackage([
            'slug' => 'wine-discovery-box',
            'name' => 'Wine Discovery Box',
            'short_description' => 'A curated selection of wines to discover new favourites.',
            'description' => 'Three hand-picked bottles with tasting notes and a food-pairing guide — delivered to your door.',
            'package_category_id' => $this->categories['wine']->id,
            'package_type' => 'wine_package',
            'pricing_type' => 'fixed',
            'base_price' => 1200,
            'min_guests' => null,
            'max_guests' => null,
            'duration_minutes' => null,
            'status' => 'active',
            'requires_chef' => false,
            'requires_date_time' => false,
            'requires_location' => true,
            'requires_guest_count' => false,
            'chef_selection_mode' => 'none',
            'sort_order' => 1,
        ]);

        $this->replaceItems($package, [
            $this->wineItem('Nederburg Baronne', 1, 1, 'Bottle 1'),
            $this->wineItem('KWV Chenin Blanc', 1, 2, 'Bottle 2'),
            $this->wineItem('Nederburg Rosé', 1, 3, 'Bottle 3'),
            $this->serviceItem('Tasting notes', 4),
            $this->serviceItem('Food-pairing guide', 5),
        ]);
    }

    private function seedWineAndCheeseEvening(): void
    {
        $package = $this->upsertPackage([
            'slug' => 'wine-and-cheese-evening',
            'name' => 'Wine & Cheese Evening',
            'short_description' => 'Wine and artisan cheese for a relaxed evening at home.',
            'description' => 'Two bottles of wine, artisan cheese board, crackers, grapes and seasonal fruit, plus a tasting guide.',
            'package_category_id' => $this->categories['food-wine']->id,
            'package_type' => 'food_wine_package',
            'pricing_type' => 'fixed',
            'base_price' => 1850,
            'status' => 'active',
            'requires_chef' => false,
            'requires_date_time' => false,
            'requires_location' => true,
            'requires_guest_count' => false,
            'chef_selection_mode' => 'none',
            'sort_order' => 2,
        ]);

        $this->replaceItems($package, [
            $this->wineItem('KWV Classic Cabernet Sauvignon', 2, 1),
            $this->serviceItem('Artisan cheese board', 2),
            $this->serviceItem('Crackers', 3),
            $this->serviceItem('Grapes and seasonal fruit', 4),
            $this->serviceItem('Tasting guide', 5),
        ]);

        $this->syncAddons($package, [
            'premium-wine-pairing',
            'chocolate-box',
            'flowers',
        ]);
    }

    private function seedPrivateWineTasting(): void
    {
        $package = $this->upsertPackage([
            'slug' => 'private-wine-tasting',
            'name' => 'Private Wine Tasting',
            'short_description' => 'Guided 90-minute wine tasting with cheese and snack pairing.',
            'description' => 'Four wine selections with guided tasting, tasting notes, and cheese/snack pairing.',
            'package_category_id' => $this->categories['wine-tasting']->id,
            'package_type' => 'wine_experience',
            'pricing_type' => 'per_person',
            'base_price' => 650,
            'min_guests' => 2,
            'max_guests' => 12,
            'duration_minutes' => 90,
            'status' => 'active',
            'requires_chef' => false,
            'requires_date_time' => true,
            'requires_location' => false,
            'location_mode' => 'at_venue',
            'requires_guest_count' => true,
            'chef_selection_mode' => 'none',
            'sort_order' => 3,
        ]);

        $this->replaceItems($package, [
            $this->serviceItem('4 wine selections', 1),
            $this->serviceItem('Guided tasting', 2),
            $this->serviceItem('Tasting notes', 3),
            $this->serviceItem('Cheese and snack pairing', 4),
            $this->serviceItem('90-minute experience', 5),
        ]);
    }

    private function seedRomanticDinnerForTwo(): void
    {
        $package = $this->upsertPackage([
            'slug' => 'romantic-dinner-for-two',
            'name' => 'Romantic Dinner for Two',
            'short_description' => 'Intimate private chef dinner with wine — perfect for two.',
            'description' => 'Private chef, 3-course dinner, 2 bottles of wine, table setup, serving, and kitchen cleanup.',
            'package_category_id' => $this->categories['private-dining']->id,
            'package_type' => 'chef_experience',
            'pricing_type' => 'per_person',
            'base_price' => 1500,
            'min_guests' => 2,
            'max_guests' => 2,
            'duration_minutes' => 180,
            'status' => 'active',
            'requires_chef' => true,
            'requires_date_time' => true,
            'requires_location' => true,
            'requires_guest_count' => true,
            'chef_selection_mode' => 'platform_assigns',
            'sort_order' => 4,
        ]);

        $this->syncMenus($package, [
            ['slug' => 'steak-dinner', 'default' => true],
            ['slug' => 'italian-dinner', 'default' => false],
        ]);

        $this->syncAddons($package, [
            'flowers',
            'celebration-cake',
            'premium-wine-pairing',
            'photography',
        ]);

        $this->replaceItems($package, [
            $this->chefItem('chef-james-banda', 'Private chef', 1),
            $this->menuItem('steak-dinner', '3-course dinner', 2),
            $this->wineItem('KWV Classic Cabernet Sauvignon', 2, 3),
            $this->serviceItem('Table setup', 4),
            $this->serviceItem('Serving', 5),
            $this->serviceItem('Kitchen cleanup', 6),
        ]);
    }

    private function seedPrivateDinnerExperience(): void
    {
        $package = $this->upsertPackage([
            'slug' => 'private-dinner-experience',
            'name' => 'Private Dinner Experience',
            'short_description' => 'Flexible private chef dinner for small groups.',
            'description' => 'Private chef, 3-course menu, wine pairing, table setup, serving, and cleanup.',
            'package_category_id' => $this->categories['private-dining']->id,
            'package_type' => 'chef_experience',
            'pricing_type' => 'per_person',
            'base_price' => 1350,
            'min_guests' => 2,
            'max_guests' => 8,
            'duration_minutes' => 180,
            'status' => 'active',
            'requires_chef' => true,
            'requires_date_time' => true,
            'requires_location' => true,
            'requires_guest_count' => true,
            'chef_selection_mode' => 'platform_assigns',
            'sort_order' => 5,
        ]);

        $this->syncMenus($package, [
            ['slug' => 'steak-dinner', 'default' => true],
            ['slug' => 'italian-dinner', 'default' => false],
            ['slug' => 'seafood-dinner', 'default' => false],
            ['slug' => 'zambian-inspired-dinner', 'default' => false],
        ]);

        $this->replaceItems($package, [
            $this->chefItem('chef-sarah-mwila', 'Private chef', 1),
            $this->menuItem('steak-dinner', '3-course menu', 2),
            $this->serviceItem('Wine pairing', 3),
            $this->serviceItem('Table setup', 4),
            $this->serviceItem('Serving', 5),
            $this->serviceItem('Cleanup', 6),
        ]);
    }

    private function seedWeekendBrunchExperience(): void
    {
        $package = $this->upsertPackage([
            'slug' => 'weekend-brunch-experience',
            'name' => 'Weekend Brunch Experience',
            'short_description' => 'Relaxed chef-led brunch with juices, coffee, and sparkling wine option.',
            'description' => 'Private chef, brunch menu, fresh juice, coffee/tea, and sparkling wine option.',
            'package_category_id' => $this->categories['brunch']->id,
            'package_type' => 'chef_experience',
            'pricing_type' => 'per_person',
            'base_price' => 950,
            'min_guests' => 2,
            'max_guests' => 8,
            'duration_minutes' => 120,
            'status' => 'active',
            'requires_chef' => true,
            'requires_date_time' => true,
            'requires_location' => true,
            'requires_guest_count' => true,
            'chef_selection_mode' => 'platform_assigns',
            'sort_order' => 6,
        ]);

        $this->syncMenus($package, [
            ['slug' => 'weekend-brunch', 'default' => true],
        ]);

        $this->syncAddons($package, [
            'flowers',
            'premium-dessert',
            'premium-wine-pairing',
        ]);

        $this->replaceItems($package, [
            $this->chefItem('chef-natasha-tembo', 'Private chef', 1),
            $this->menuItem('weekend-brunch', 'Brunch menu', 2),
            $this->serviceItem('Fresh juice', 3),
            $this->serviceItem('Coffee and tea', 4),
            $this->wineItem('KWV Cap Classique Brut', 1, 5, 'Sparkling wine option'),
            $this->serviceItem('Fruit platter (add-on available)', 6),
        ]);
    }

    private function seedBirthdayCelebration(): void
    {
        $package = $this->upsertPackage([
            'slug' => 'birthday-celebration-package',
            'name' => 'Birthday Celebration Package',
            'short_description' => 'Birthday celebration with chef, cake, and table decoration.',
            'description' => 'Private chef, 3-course meal, 2 bottles of wine, birthday cake, basic table decoration, and serving.',
            'package_category_id' => $this->categories['celebrations']->id,
            'package_type' => 'event_package',
            'pricing_type' => 'starting_from',
            'base_price' => 2500,
            'min_guests' => 4,
            'max_guests' => 12,
            'duration_minutes' => 180,
            'status' => 'active',
            'requires_chef' => true,
            'requires_date_time' => true,
            'requires_location' => true,
            'requires_guest_count' => true,
            'chef_selection_mode' => 'platform_assigns',
            'sort_order' => 7,
        ]);

        $this->syncAddons($package, [
            'extra-bottle',
            'flowers',
            'photography',
            'extra-waiter',
            'table-decoration',
        ]);

        $this->replaceItems($package, [
            $this->chefItem('chef-michael-phiri', 'Private chef', 1),
            $this->menuItem('italian-dinner', '3-course meal', 2),
            $this->wineItem('Nederburg Baronne', 2, 3),
            $this->addonItem('celebration-cake', 1, 4),
            $this->serviceItem('Basic table decoration', 5),
            $this->serviceItem('Serving', 6),
        ]);
    }

    private function seedWineAndDinnerForFriends(): void
    {
        $package = $this->upsertPackage([
            'slug' => 'wine-and-dinner-for-friends',
            'name' => 'Wine & Dinner for Friends',
            'short_description' => 'Social shared dinner with wine for groups of friends.',
            'description' => 'Private chef, shared dinner, 3 bottles of wine, cheese board, table setup, and cleanup.',
            'package_category_id' => $this->categories['food-wine']->id,
            'package_type' => 'social_experience',
            'pricing_type' => 'per_person',
            'base_price' => 1200,
            'min_guests' => 4,
            'max_guests' => 10,
            'duration_minutes' => 180,
            'status' => 'active',
            'requires_chef' => true,
            'requires_date_time' => true,
            'requires_location' => true,
            'requires_guest_count' => true,
            'chef_selection_mode' => 'platform_assigns',
            'sort_order' => 8,
        ]);

        $this->syncAddons($package, [
            'extra-bottle',
            'premium-dessert',
            'extra-waiter',
            'premium-wine-pairing',
        ]);

        $this->replaceItems($package, [
            $this->chefItem('chef-daniel-zulu', 'Private chef', 1),
            $this->serviceItem('Shared dinner', 2),
            $this->wineItem('Maison Dubois Bordeaux Rouge', 1, 3, 'Wine bottle 1'),
            $this->wineItem('Villa Toscana Chianti Classico', 1, 4, 'Wine bottle 2'),
            $this->wineItem('Nederburg Sauvignon Blanc', 1, 5, 'Wine bottle 3'),
            $this->addonItem('cheese-board', 1, 6),
            $this->serviceItem('Table setup', 7),
            $this->serviceItem('Cleanup', 8),
        ]);
    }

    private function seedCorporateWineDinner(): void
    {
        $package = $this->upsertPackage([
            'slug' => 'corporate-wine-dinner',
            'name' => 'Corporate Wine Dinner',
            'short_description' => 'Large-scale corporate wine dinner — request a custom quote.',
            'description' => 'Professional chef, multi-course dinner, wine selection, serving staff, table setup, and event coordination.',
            'package_category_id' => $this->categories['corporate']->id,
            'package_type' => 'event_package',
            'pricing_type' => 'custom_quote',
            'base_price' => 0,
            'min_guests' => 10,
            'max_guests' => 50,
            'duration_minutes' => 240,
            'status' => 'active',
            'requires_chef' => true,
            'requires_date_time' => true,
            'requires_location' => true,
            'requires_guest_count' => true,
            'chef_selection_mode' => 'platform_assigns',
            'sort_order' => 9,
        ]);

        $this->replaceItems($package, [
            $this->chefItem('chef-james-banda', 'Professional chef', 1),
            $this->menuItem('five-course-tasting-menu', 'Multi-course dinner', 2),
            $this->serviceItem('Wine selection', 3),
            $this->serviceItem('Serving staff', 4),
            $this->serviceItem('Table setup', 5),
            $this->serviceItem('Event coordination', 6),
        ]);
    }

    private function seedPremiumWineAndDining(): void
    {
        $package = $this->upsertPackage([
            'slug' => 'premium-wine-and-dining-experience',
            'name' => 'Premium Wine & Dining Experience',
            'short_description' => 'Luxury 5-course tasting menu with premium wine pairing.',
            'description' => 'Private chef, 5-course tasting menu, premium wine pairing, sommelier-style presentation, table styling, professional serving, and kitchen cleanup.',
            'package_category_id' => $this->categories['luxury-experiences']->id,
            'package_type' => 'luxury_experience',
            'pricing_type' => 'per_person',
            'base_price' => 2500,
            'min_guests' => 2,
            'max_guests' => 10,
            'duration_minutes' => 210,
            'status' => 'active',
            'requires_chef' => true,
            'requires_date_time' => true,
            'requires_location' => true,
            'requires_guest_count' => true,
            'chef_selection_mode' => 'platform_assigns',
            'sort_order' => 10,
        ]);

        $this->syncMenus($package, [
            ['slug' => 'five-course-tasting-menu', 'default' => true],
        ]);

        $this->syncAddons($package, [
            'premium-dessert',
            'flowers',
            'photography',
            'extra-waiter',
        ]);

        $this->replaceItems($package, [
            $this->chefItem('chef-sarah-mwila', 'Private chef', 1),
            $this->menuItem('five-course-tasting-menu', '5-course tasting menu', 2),
            $this->serviceItem('Premium wine pairing', 3),
            $this->serviceItem('Sommelier-style wine presentation', 4),
            $this->serviceItem('Table styling', 5),
            $this->serviceItem('Professional serving', 6),
            $this->serviceItem('Kitchen cleanup', 7),
        ]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function upsertPackage(array $attributes): Package
    {
        $cover = $attributes['cover_image'] ?? 'https://images.unsplash.com/photo-1414235077428-338989a2e8c0?w=800';
        unset($attributes['cover_image']);

        $package = Package::query()->updateOrCreate(
            ['slug' => $attributes['slug']],
            $attributes,
        );

        if (blank($package->cover_image)) {
            $package->update(['cover_image' => $cover]);
        }

        return $package;
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     */
    private function replaceItems(Package $package, array $items): void
    {
        PackageItem::query()->where('package_id', $package->id)->delete();

        foreach ($items as $item) {
            if ($item !== null) {
                PackageItem::query()->create(array_merge($item, [
                    'package_id' => $package->id,
                    'included' => true,
                ]));
            }
        }
    }

    /**
     * @param  array<int, string>  $addonSlugs
     */
    private function syncAddons(Package $package, array $addonSlugs): void
    {
        $sync = [];
        foreach ($addonSlugs as $slug) {
            if (isset($this->addons[$slug])) {
                $sync[$this->addons[$slug]->id] = [
                    'price_override' => null,
                    'is_available' => true,
                ];
            }
        }
        $package->experienceAddons()->sync($sync);
    }

    /**
     * @param  array<int, array{slug: string, default: bool}>  $menus
     */
    private function syncMenus(Package $package, array $menus): void
    {
        $sync = [];
        foreach ($menus as $menu) {
            if (isset($this->menus[$menu['slug']])) {
                $sync[$this->menus[$menu['slug']]->id] = [
                    'is_default' => $menu['default'],
                ];
            }
        }
        $package->menus()->sync($sync);
    }

    private function wineItem(string $wineName, int $quantity, int $sortOrder, ?string $title = null): ?array
    {
        $wine = Wine::query()->where('name', $wineName)->first();
        if (! $wine) {
            return $this->serviceItem($title ?? $wineName, $sortOrder);
        }

        return [
            'item_type' => 'wine',
            'wine_id' => $wine->id,
            'title' => $title ?? $wine->name,
            'quantity' => $quantity,
            'sort_order' => $sortOrder,
        ];
    }

    private function menuItem(string $menuSlug, string $title, int $sortOrder): ?array
    {
        $menu = $this->menus[$menuSlug] ?? null;
        if (! $menu) {
            return $this->serviceItem($title, $sortOrder);
        }

        return [
            'item_type' => 'menu',
            'menu_id' => $menu->id,
            'title' => $title,
            'quantity' => 1,
            'sort_order' => $sortOrder,
        ];
    }

    private function chefItem(string $chefSlug, string $title, int $sortOrder): ?array
    {
        $chef = $this->chefs[$chefSlug] ?? null;
        if (! $chef) {
            return $this->serviceItem($title, $sortOrder);
        }

        return [
            'item_type' => 'chef_service',
            'chef_id' => $chef->id,
            'title' => $title,
            'quantity' => 1,
            'sort_order' => $sortOrder,
        ];
    }

    private function addonItem(string $addonSlug, int $quantity, int $sortOrder): ?array
    {
        $addon = $this->addons[$addonSlug] ?? null;
        if (! $addon) {
            return null;
        }

        return [
            'item_type' => 'addon',
            'experience_addon_id' => $addon->id,
            'title' => $addon->name,
            'quantity' => $quantity,
            'sort_order' => $sortOrder,
        ];
    }

    private function serviceItem(string $title, int $sortOrder): array
    {
        return [
            'item_type' => 'service',
            'title' => $title,
            'quantity' => 1,
            'sort_order' => $sortOrder,
        ];
    }
}
