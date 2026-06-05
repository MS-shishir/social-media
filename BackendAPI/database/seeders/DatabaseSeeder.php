<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Post;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Cleanup existing seeded users to prevent unique constraint violations on re-run
        // This will cascade delete their posts as well.
        User::where('email', 'like', 'user%@example.com')->delete();

        // Keep or create the primary test user
        $testUser = User::where('email', 'test@example.com')->first();
        if (!$testUser) {
            $testUser = User::create([
                'name' => 'Test User',
                'username' => 'testuser',
                'email' => 'test@example.com',
                'password' => Hash::make('password'),
                'bio' => 'This is a test account for testing the application.',
                'job_title' => 'QA Engineer',
                'website' => 'https://example.com',
                'is_verified' => true,
                'avatar' => 'https://images.unsplash.com/photo-1535713875002-d1d0cf377fde?auto=format&fit=crop&w=150&h=150&q=80',
                'cover' => 'https://images.unsplash.com/photo-1618005182384-a83a8bd57fbe?auto=format&fit=crop&w=800&q=80',
            ]);
        } else {
            // Delete test user's posts so they start fresh
            $testUser->posts()->delete();
        }

        // Realistic avatar URLs
        $avatars = [
            'https://images.unsplash.com/photo-1534528741775-53994a69daeb?auto=format&fit=crop&w=150&h=150&q=80',
            'https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?auto=format&fit=crop&w=150&h=150&q=80',
            'https://images.unsplash.com/photo-1494790108377-be9c29b29330?auto=format&fit=crop&w=150&h=150&q=80',
            'https://images.unsplash.com/photo-1500648767791-00dcc994a43e?auto=format&fit=crop&w=150&h=150&q=80',
            'https://images.unsplash.com/photo-1438761681033-6461ffad8d80?auto=format&fit=crop&w=150&h=150&q=80',
            'https://images.unsplash.com/photo-1472099645785-5658abf4ff4e?auto=format&fit=crop&w=150&h=150&q=80',
            'https://images.unsplash.com/photo-1544005313-94ddf0286df2?auto=format&fit=crop&w=150&h=150&q=80',
            'https://images.unsplash.com/photo-1519085360753-af0119f7cbe7?auto=format&fit=crop&w=150&h=150&q=80',
            'https://images.unsplash.com/photo-1517841905240-472988babdf9?auto=format&fit=crop&w=150&h=150&q=80',
            'https://images.unsplash.com/photo-1539571696357-5a69c17a67c6?auto=format&fit=crop&w=150&h=150&q=80',
            'https://images.unsplash.com/photo-1501196354995-cbb51c65aaea?auto=format&fit=crop&w=150&h=150&q=80',
            'https://images.unsplash.com/photo-1508214751196-bcfd4ca60f91?auto=format&fit=crop&w=150&h=150&q=80',
            'https://images.unsplash.com/photo-1531746020798-e6953c6e8e04?auto=format&fit=crop&w=150&h=150&q=80',
            'https://images.unsplash.com/photo-1522075469751-3a6694fb2f61?auto=format&fit=crop&w=150&h=150&q=80',
            'https://images.unsplash.com/photo-1580489944761-15a19d654956?auto=format&fit=crop&w=150&h=150&q=80',
        ];

        // Realistic cover URLs
        $covers = [
            'https://images.unsplash.com/photo-1618005182384-a83a8bd57fbe?auto=format&fit=crop&w=800&q=80',
            'https://images.unsplash.com/photo-1579546929518-9e396f3cc809?auto=format&fit=crop&w=800&q=80',
            'https://images.unsplash.com/photo-1528459801416-a9e53bbf4e17?auto=format&fit=crop&w=800&q=80',
            'https://images.unsplash.com/photo-1507525428034-b723cf961d3e?auto=format&fit=crop&w=800&q=80',
            'https://images.unsplash.com/photo-1557683316-973673baf926?auto=format&fit=crop&w=800&q=80',
            'https://images.unsplash.com/photo-1507842217343-583bb7270b66?auto=format&fit=crop&w=800&q=80',
            'https://images.unsplash.com/photo-1470071459604-3b5ec3a7fe05?auto=format&fit=crop&w=800&q=80',
        ];

        // Realistic post image URLs
        $postImages = [
            'https://images.unsplash.com/photo-1498050108023-c5249f4df085?auto=format&fit=crop&w=800&q=80',
            'https://images.unsplash.com/photo-1470071459604-3b5ec3a7fe05?auto=format&fit=crop&w=800&q=80',
            'https://images.unsplash.com/photo-1506744038136-46273834b3fb?auto=format&fit=crop&w=800&q=80',
            'https://images.unsplash.com/photo-1513694203232-719a280e022f?auto=format&fit=crop&w=800&q=80',
            'https://images.unsplash.com/photo-1454165804606-c3d57bc86b40?auto=format&fit=crop&w=800&q=80',
            'https://images.unsplash.com/photo-1511556532299-8f662fc26c06?auto=format&fit=crop&w=800&q=80',
            'https://images.unsplash.com/photo-1493612276216-ee3925520721?auto=format&fit=crop&w=800&q=80',
            'https://images.unsplash.com/photo-1504674900247-0877df9cc836?auto=format&fit=crop&w=800&q=80',
            'https://images.unsplash.com/photo-1488590528505-98d2b5aba04b?auto=format&fit=crop&w=800&q=80',
            'https://images.unsplash.com/photo-1501854140801-50d01698950b?auto=format&fit=crop&w=800&q=80',
            'https://images.unsplash.com/photo-1441974231531-c6227db76b6e?auto=format&fit=crop&w=800&q=80',
            'https://images.unsplash.com/photo-1531297484001-80022131f5a1?auto=format&fit=crop&w=800&q=80',
            'https://images.unsplash.com/photo-1472214222541-d510753a4907?auto=format&fit=crop&w=800&q=80',
            'https://images.unsplash.com/photo-1517248135467-4c7edcad34c4?auto=format&fit=crop&w=800&q=80',
        ];

        // Public sample video URLs (standard MP4s that support streaming/seeking and loop in browser)
        $postVideos = [
            'https://vjs.zencdn.net/v/oceans.mp4',
            'https://www.w3schools.com/html/mov_bbb.mp4',
            // 'https://interactive-examples.mdn.mozilla.org/media/cc0-videos/flower.mp4',
            'https://media.w3.org/2010/05/sintel/trailer_hd.mp4',
            'https://media.w3.org/2010/05/bunny/trailer.mp4',
            'https://www.w3schools.com/html/movie.mp4',
        ];

        // Realistic post content captions (English & Bengali mixed)
        $captions = [
            'Just launched my new project! Super excited to share it with everyone. 🚀💻 #buildinpublic #dev',
            'আজকের সকালটা দারুণ ছিল! প্রকৃতি আসলেই অসাধারণ। 🌿✨ #nature #morning',
            'Coding late into the night. Coffee is my only savior right now. ☕️🤖 #programmerlife #nightowl',
            'আড্ডা আর চা ছাড়া কি বিকেল জমে? বন্ধুদের সাথে চমৎকার একটা সময় কাটালাম। ☕️👥',
            'Exploring the beauty of Sajek Valley. Highly recommended if you love hills and clouds! ⛰️☁️ #travelbangladesh #sajek',
            'Just finished reading "Atomic Habits". The power of 1% improvement daily is real! 📚💡 #learning #growth',
            'বৃষ্টির দিনে এক কাপ গরম চা আর খিচুড়ি! এর চেয়ে শান্তির আর কি হতে পারে? 🌧️🍲 #rainyday #bengalifood',
            'A beautiful sunset from my balcony. Endings can be beautiful too. 🌅 #peaceful #vibes',
            'Working on a new Vue 3 component. The Composition API makes state management so clean! ⚛️ #webdev #frontend',
            'অবশেষে নতুন গিটারটা কিনেই ফেললাম! এখন শুধু প্র্যাকটিস করার পালা। 🎸🎵 #musiclife',
            'Had an amazing dinner tonight at a new cafe. The decor was stunning! 🍕🍝 #foodie #cafe',
            'Always remember: Consistency is key. Keep pushing forward no matter how slow you go. 💪💯 #motivation #startup',
            'নতুন টেকনোলজি শেখার মজাই আলাদা। এখন গো-ল্যাং শিখছি, দারুণ লাগছে! 🐹💻 #golang #coding',
            'A nice weekend getaway. Refreshing my mind before another busy week. 🌲🎒 #getaway #naturelovers',
            'What is your favorite programming language in 2026? Let me know in the comments! 👇💬 #polling #devcommunity',
        ];

        $bios = [
            'Software Engineer & Tech Enthusiast 💻 | Builder of cool stuff.',
            'Travel blogger ✈️ | Exploring the world one city at a time.',
            'Food lover 🍕 | Cooking is my therapy.',
            'Digital Artist & Designer 🎨 | Creating visual stories.',
            'Musician & Dreamer 🎸 | Strumming my way through life.',
            'Entrepreneur | Coffee addict ☕️ | Founder at TechNext.',
            'Student | Lifelong Learner | Passionate about AI & ML. 🤖',
            'Photographer 📷 | Capturing moments in time.',
            'Fitness enthusiast 🏋️‍♂️ | Healthy mind in a healthy body.',
            'Bookworm 📚 | Writing my own story.',
        ];

        $jobs = [
            'Full Stack Developer',
            'Content Creator',
            'UI/UX Designer',
            'Product Manager',
            'Tech Writer',
            'Software Architect',
            'QA Engineer',
            'Data Scientist',
            'Marketing Specialist',
            'Freelance Designer',
        ];

        $names = [
            'Shishir Rahman', 'Anika Tabassum', 'Tanvir Ahmed', 'Nabila Islam', 
            'Sajid Hossain', 'Farzana Yasmin', 'Arifur Rahman', 'Sadia Afrin',
            'Imran Khan', 'Sumaiya Akhtar', 'Rakibul Hasan', 'Tasmiah Jahan',
            'Mashiat Rahman', 'Mehedi Hasan', 'Jannatul Fardous', 'Zubayer Alom',
            'Rumpa Dey', 'Adnan Kabir', 'Ishrat Jahan', 'Sabbir Ahmed',
            'Nusrat Jahan', 'Riad Hasan', 'Maliha Islam', 'Tahmid Chowdhury',
            'Ayesha Siddiqua', 'Naimur Rahman', 'Fariha Tasnim', 'Kamrul Hasan',
            'Tasnim Anjum', 'Zahidul Islam', 'Sanjida Akhter', 'Asif Mahmud',
            'Jarin Tasnim', 'Mahbubur Rahman', 'Nigar Sultana', 'Saif Uddin',
            'Sufia Kamal', 'Shahrukh Khan', 'Salman F Rahman', 'Tamim Iqbal',
            'Shakib Al Hasan', 'Mushfiqur Rahim', 'Mustafizur Rahman', 'Soumya Sarkar',
            'Taskin Ahmed', 'Mehidy Hasan Miraz', 'Litton Das', 'Mahmudullah Riyad',
            'Sabbir Rahman', 'Rubel Hossain', 'Shafiul Islam', 'Taijul Islam',
            'Abu Hider Rony', 'Mosaddek Hossain', 'Sunzamul Islam', 'Anamul Haque Bijoy'
        ];

        // Let's generate 55 users
        $password = Hash::make('password');
        
        $users = [];
        for ($i = 0; $i < 55; $i++) {
            $name = $names[$i % count($names)];
            // Make name unique if index exceeds array count
            if ($i >= count($names)) {
                $name .= ' ' . ($i - count($names) + 2);
            }
            
            $username = Str::slug($name, '') . ($i + 1);
            $email = "user" . ($i + 1) . "@example.com";
            
            $user = User::create([
                'name' => $name,
                'username' => $username,
                'email' => $email,
                'password' => $password,
                'avatar' => $avatars[$i % count($avatars)],
                'cover' => $covers[$i % count($covers)],
                'bio' => $bios[$i % count($bios)],
                'job_title' => $jobs[$i % count($jobs)],
                'website' => 'https://' . $username . '.dev',
                'is_verified' => ($i % 5 === 0), // 20% verified users
                'is_private' => ($i % 10 === 0), // 10% private profiles
                'email_verified_at' => now(),
            ]);

            $users[] = $user;
        }

        // Add the test user to the list so they also get some posts
        $users[] = $testUser;

        // Generate posts
        foreach ($users as $index => $user) {
            // Determine number of posts for this user (0 to 3)
            $postCount = ($index % 4 === 0) ? 0 : (($index % 3 === 0) ? 3 : (($index % 2 === 0) ? 2 : 1));
            
            for ($p = 0; $p < $postCount; $p++) {
                $privacy = 'public';
                if ($user->is_private) {
                    $privacy = 'friends';
                }
                
                // Randomize post type
                // 0 = Text only, 1 = Single Image, 2 = Multiple Images, 3 = Video, 4 = Text + Image, 5 = Text + Video
                $postType = ($index + $p) % 6;
                
                $content = $captions[($index * 3 + $p) % count($captions)];
                $images = null;
                $video = null;
                
                if ($postType === 0) {
                    // Text only
                    $images = [];
                } elseif ($postType === 1) {
                    // Single Image
                    $images = [$postImages[($index * 2 + $p) % count($postImages)]];
                } elseif ($postType === 2) {
                    // Multiple Images (2 to 4)
                    $imgCount = 2 + (($index + $p) % 3);
                    $images = [];
                    for ($k = 0; $k < $imgCount; $k++) {
                        $images[] = $postImages[($index * 2 + $p + $k) % count($postImages)];
                    }
                } elseif ($postType === 3) {
                    // Video only (both images cast and video field populated)
                    $vUrl = $postVideos[($index + $p) % count($postVideos)];
                    $images = [$vUrl];
                    $video = $vUrl;
                    $content = ''; // Video only
                } elseif ($postType === 4) {
                    // Text + Image
                    $images = [$postImages[($index * 2 + $p + 5) % count($postImages)]];
                } elseif ($postType === 5) {
                    // Text + Video
                    $vUrl = $postVideos[($index + $p + 3) % count($postVideos)];
                    $images = [$vUrl];
                    $video = $vUrl;
                }

                $visibility = $privacy === 'friends' ? 'friends' : 'public';

                Post::create([
                    'user_id' => $user->id,
                    'content' => $content,
                    'images' => $images,
                    'video' => $video,
                    'privacy' => $privacy,
                    'visibility' => $visibility,
                    'is_hidden' => false,
                    'created_at' => now()->subHours(max(1, ($index * 2) + $p))->subMinutes($p * 10),
                    'updated_at' => now()->subHours(max(1, ($index * 2) + $p))->subMinutes($p * 10),
                ]);
            }
        }
    }
}
