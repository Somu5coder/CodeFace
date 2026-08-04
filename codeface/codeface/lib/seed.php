<?php
declare(strict_types=1);

/**
 * Seed data — 12 hand-written problems with real test cases, 4 demo users,
 * seeded solve history, 3 hackathons, and one demo room (code DEMO42).
 * Runs once, inside a transaction, the first time the DB is created.
 *
 * Demo accounts (see README): alice / bob / carol / dev_mike — password: password123
 */
function seed_database(PDO $pdo): void {
    $pdo->beginTransaction();
    try {
        seed_problems($pdo);
        $uids = seed_users($pdo);
        seed_submissions($pdo, $uids);
        seed_hackathons($pdo, $uids);
        seed_demo_room($pdo, $uids);
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

function seed_problems(PDO $pdo): void {
    $ins = $pdo->prepare(
        'INSERT INTO problems (slug, title, difficulty, description, tags, function_name, starter_js, solution_js, tests_json, points)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    foreach (seed_problem_list() as $p) {
        $ins->execute([
            $p['slug'], $p['title'], $p['difficulty'], $p['description'], $p['tags'],
            $p['function_name'], $p['starter_js'], $p['solution_js'],
            json_encode($p['tests'], JSON_UNESCAPED_SLASHES),
            $p['points'],
        ]);
    }
}

function seed_problem_list(): array {
    $E = 10; $M = 20; $H = 35;
    return [
        [
            'slug' => 'fizzbuzz', 'title' => 'FizzBuzz', 'difficulty' => 'easy', 'points' => $E,
            'tags' => 'math,strings,warmup',
            'function_name' => 'fizzBuzz',
            'description' => '<p>Return an array of strings for the numbers <code>1</code> to <code>n</code>, but:</p><ul><li>multiples of 3 become <code>"Fizz"</code></li><li>multiples of 5 become <code>"Buzz"</code></li><li>multiples of both become <code>"FizzBuzz"</code></li><li>everything else stays as the number in string form</li></ul><h4>Example</h4><pre><code>fizzBuzz(5) → ["1","2","Fizz","4","Buzz"]</code></pre><h4>Constraints</h4><ul><li><code>1 ≤ n ≤ 10⁴</code></li></ul>',
            'starter_js' => "/**\n * @param {number} n\n * @return {string[]}\n */\nfunction fizzBuzz(n) {\n  // TODO\n}\n",
            'solution_js' => "function fizzBuzz(n){const o=[];for(let i=1;i<=n;i++){o.push(i%15===0?'FizzBuzz':i%3===0?'Fizz':i%5===0?'Buzz':String(i));}return o;}",
            'tests' => [
                ['args' => [3],  'expected' => ['1', '2', 'Fizz'], 'visible' => true],
                ['args' => [5],  'expected' => ['1', '2', 'Fizz', '4', 'Buzz'], 'visible' => true],
                ['args' => [15], 'expected' => ['1','2','Fizz','4','Buzz','Fizz','7','8','Fizz','Buzz','11','Fizz','13','14','FizzBuzz'], 'visible' => false],
                ['args' => [1],  'expected' => ['1'], 'visible' => false],
            ],
        ],
        [
            'slug' => 'reverse-string', 'title' => 'Reverse String', 'difficulty' => 'easy', 'points' => $E,
            'tags' => 'strings,two-pointers,warmup',
            'function_name' => 'reverseString',
            'description' => '<p>Given a string <code>s</code>, return it reversed.</p><h4>Example</h4><pre><code>reverseString("hello") → "olleh"</code></pre><h4>Follow-up</h4><p>Do it without using the built-in <code>reverse()</code> method.</p>',
            'starter_js' => "/**\n * @param {string} s\n * @return {string}\n */\nfunction reverseString(s) {\n  // TODO\n}\n",
            'solution_js' => "function reverseString(s){let o='';for(let i=s.length-1;i>=0;i--)o+=s[i];return o;}",
            'tests' => [
                ['args' => ['hello'],    'expected' => 'olleh', 'visible' => true],
                ['args' => ['Codeface'], 'expected' => 'ecafedoC', 'visible' => true],
                ['args' => [''],         'expected' => '', 'visible' => false],
                ['args' => ['ab'],       'expected' => 'ba', 'visible' => false],
                ['args' => ['racecar'],  'expected' => 'racecar', 'visible' => false],
            ],
        ],
        [
            'slug' => 'palindrome-number', 'title' => 'Palindrome Number', 'difficulty' => 'easy', 'points' => $E,
            'tags' => 'math',
            'function_name' => 'isPalindrome',
            'description' => '<p>Given an integer <code>x</code>, return <code>true</code> if <code>x</code> is a palindrome, and <code>false</code> otherwise. An integer is a palindrome when it reads the same forward and backward.</p><h4>Examples</h4><pre><code>isPalindrome(121)  → true\nisPalindrome(-121) → false   // the minus sign breaks it\nisPalindrome(10)   → false</code></pre><h4>Follow-up</h4><p>Solve it without converting the integer to a string.</p>',
            'starter_js' => "/**\n * @param {number} x\n * @return {boolean}\n */\nfunction isPalindrome(x) {\n  // TODO\n}\n",
            'solution_js' => "function isPalindrome(x){if(x<0)return false;let o=x,r=0;while(o>0){r=r*10+o%10;o=Math.floor(o/10);}return r===x;}",
            'tests' => [
                ['args' => [121],  'expected' => true,  'visible' => true],
                ['args' => [-121], 'expected' => false, 'visible' => true],
                ['args' => [10],   'expected' => false, 'visible' => false],
                ['args' => [0],    'expected' => true,  'visible' => false],
                ['args' => [1221], 'expected' => true,  'visible' => false],
            ],
        ],
        [
            'slug' => 'two-sum', 'title' => 'Two Sum', 'difficulty' => 'easy', 'points' => $E,
            'tags' => 'arrays,hashmap,classic',
            'function_name' => 'twoSum',
            'description' => '<p>Given an array of integers <code>nums</code> and an integer <code>target</code>, return the indices of the two numbers that add up to <code>target</code>.</p><p>Each input has <strong>exactly one</strong> solution, and you may not use the same element twice. Return the indices in <strong>ascending order</strong>.</p><h4>Example</h4><pre><code>twoSum([2,7,11,15], 9) → [0,1]   // nums[0] + nums[1] === 9</code></pre><h4>Constraints</h4><ul><li><code>2 ≤ nums.length ≤ 10⁴</code></li></ul><h4>Follow-up</h4><p>Can you do it in better than O(n²)?</p>',
            'starter_js' => "/**\n * @param {number[]} nums\n * @param {number} target\n * @return {number[]} indices in ascending order\n */\nfunction twoSum(nums, target) {\n  // TODO\n}\n",
            'solution_js' => "function twoSum(nums,target){const seen=new Map();for(let i=0;i<nums.length;i++){const need=target-nums[i];if(seen.has(need))return [seen.get(need),i];seen.set(nums[i],i);}return [];}",
            'tests' => [
                ['args' => [[2, 7, 11, 15], 9], 'expected' => [0, 1], 'visible' => true],
                ['args' => [[3, 2, 4], 6],      'expected' => [1, 2], 'visible' => true],
                ['args' => [[3, 3], 6],         'expected' => [0, 1], 'visible' => false],
                ['args' => [[1, 5, 9, 13], 18], 'expected' => [1, 3], 'visible' => false],
            ],
        ],
        [
            'slug' => 'climbing-stairs', 'title' => 'Climbing Stairs', 'difficulty' => 'easy', 'points' => $E,
            'tags' => 'dp,math,fibonacci',
            'function_name' => 'climbStairs',
            'description' => '<p>You are climbing a staircase with <code>n</code> steps. Each time you can climb <strong>1 or 2</strong> steps. In how many distinct ways can you reach the top?</p><h4>Example</h4><pre><code>climbStairs(2) → 2   // 1+1, 2\nclimbStairs(3) → 3   // 1+1+1, 1+2, 2+1</code></pre><h4>Constraints</h4><ul><li><code>1 ≤ n ≤ 45</code></li></ul>',
            'starter_js' => "/**\n * @param {number} n\n * @return {number}\n */\nfunction climbStairs(n) {\n  // TODO\n}\n",
            'solution_js' => "function climbStairs(n){let a=1,b=1;for(let i=0;i<n;i++){[a,b]=[b,a+b];}return a;}",
            'tests' => [
                ['args' => [2],  'expected' => 2,  'visible' => true],
                ['args' => [3],  'expected' => 3,  'visible' => true],
                ['args' => [5],  'expected' => 8,  'visible' => false],
                ['args' => [1],  'expected' => 1,  'visible' => false],
                ['args' => [10], 'expected' => 89, 'visible' => false],
                ['args' => [45], 'expected' => 1836311903, 'visible' => false],
            ],
        ],
        [
            'slug' => 'move-zeroes', 'title' => 'Move Zeroes', 'difficulty' => 'easy', 'points' => $E,
            'tags' => 'arrays,two-pointers',
            'function_name' => 'moveZeroes',
            'description' => '<p>Given an integer array <code>nums</code>, move all <code>0</code>s to the end of it while maintaining the relative order of the non-zero elements. Return the resulting array.</p><h4>Example</h4><pre><code>moveZeroes([0,1,0,3,12]) → [1,3,12,0,0]</code></pre><h4>Follow-up</h4><p>Minimize the total number of operations.</p>',
            'starter_js' => "/**\n * @param {number[]} nums\n * @return {number[]}\n */\nfunction moveZeroes(nums) {\n  // TODO\n}\n",
            'solution_js' => "function moveZeroes(nums){let w=0;for(let r=0;r<nums.length;r++){if(nums[r]!==0){[nums[w],nums[r]]=[nums[r],nums[w]];w++;}}return nums;}",
            'tests' => [
                ['args' => [[0, 1, 0, 3, 12]], 'expected' => [1, 3, 12, 0, 0], 'visible' => true],
                ['args' => [[0]],               'expected' => [0], 'visible' => true],
                ['args' => [[1, 2, 3]],         'expected' => [1, 2, 3], 'visible' => false],
                ['args' => [[4, 0, 5, 0, 1]],   'expected' => [4, 5, 1, 0, 0], 'visible' => false],
            ],
        ],
        [
            'slug' => 'max-subarray', 'title' => 'Maximum Subarray', 'difficulty' => 'medium', 'points' => $M,
            'tags' => 'arrays,dp,kadane',
            'function_name' => 'maxSubArray',
            'description' => '<p>Given an integer array <code>nums</code>, find the contiguous subarray with the largest sum, and return its sum.</p><h4>Example</h4><pre><code>maxSubArray([-2,1,-3,4,-1,2,1,-5,4]) → 6   // [4,-1,2,1]</code></pre><h4>Follow-up</h4><p>Once you have an O(n) solution (Kadane\u0027s algorithm), try the divide-and-conquer variant.</p>',
            'starter_js' => "/**\n * @param {number[]} nums\n * @return {number}\n */\nfunction maxSubArray(nums) {\n  // TODO\n}\n",
            'solution_js' => "function maxSubArray(nums){let best=nums[0],cur=nums[0];for(let i=1;i<nums.length;i++){cur=Math.max(nums[i],cur+nums[i]);best=Math.max(best,cur);}return best;}",
            'tests' => [
                ['args' => [[-2, 1, -3, 4, -1, 2, 1, -5, 4]], 'expected' => 6,  'visible' => true],
                ['args' => [[1]],                              'expected' => 1,  'visible' => true],
                ['args' => [[5, 4, -1, 7, 8]],                 'expected' => 23, 'visible' => false],
                ['args' => [[-1, -2, -3]],                     'expected' => -1, 'visible' => false],
            ],
        ],
        [
            'slug' => 'search-rotated', 'title' => 'Search in Rotated Sorted Array', 'difficulty' => 'medium', 'points' => $M,
            'tags' => 'arrays,binary-search',
            'function_name' => 'searchRotated',
            'description' => '<p>An array <code>nums</code> sorted in ascending order (with <strong>distinct</strong> values) was rotated at an unknown pivot. For example, <code>[0,1,2,4,5,6,7]</code> might become <code>[4,5,6,7,0,1,2]</code>.</p><p>Given the rotated array and an integer <code>target</code>, return the index of <code>target</code>, or <code>-1</code> if it is not present.</p><p>You must write an algorithm with <code>O(log n)</code> runtime.</p><h4>Example</h4><pre><code>searchRotated([4,5,6,7,0,1,2], 0) → 4</code></pre>',
            'starter_js' => "/**\n * @param {number[]} nums\n * @param {number} target\n * @return {number} index or -1\n */\nfunction searchRotated(nums, target) {\n  // TODO\n}\n",
            'solution_js' => "function searchRotated(nums,target){let l=0,r=nums.length-1;while(l<=r){const m=(l+r)>>1;if(nums[m]===target)return m;if(nums[l]<=nums[m]){if(target>=nums[l]&&target<nums[m])r=m-1;else l=m+1;}else{if(target>nums[m]&&target<=nums[r])l=m+1;else r=m-1;}}return -1;}",
            'tests' => [
                ['args' => [[4, 5, 6, 7, 0, 1, 2], 0], 'expected' => 4,  'visible' => true],
                ['args' => [[4, 5, 6, 7, 0, 1, 2], 3], 'expected' => -1, 'visible' => true],
                ['args' => [[1], 0],                   'expected' => -1, 'visible' => false],
                ['args' => [[3, 1], 1],                'expected' => 1,  'visible' => false],
                ['args' => [[5, 1, 3], 5],             'expected' => 0,  'visible' => false],
            ],
        ],
        [
            'slug' => 'group-anagrams', 'title' => 'Group Anagrams', 'difficulty' => 'medium', 'points' => $M,
            'tags' => 'strings,hashmap,sorting',
            'function_name' => 'groupAnagrams',
            'description' => '<p>Given an array of strings <code>strs</code>, group the anagrams together.</p><p>To keep output deterministic for the judge:</p><ul><li>sort the words inside each group alphabetically</li><li>sort the groups by their first word</li></ul><h4>Example</h4><pre><code>groupAnagrams(["eat","tea","tan","ate","nat","bat"])\n→ [["ate","eat","tea"],["bat"],["nat","tan"]]</code></pre>',
            'starter_js' => "/**\n * @param {string[]} strs\n * @return {string[][]}\n */\nfunction groupAnagrams(strs) {\n  // TODO\n}\n",
            'solution_js' => "function groupAnagrams(strs){const m=new Map();for(const s of strs){const k=[...s].sort().join('');if(!m.has(k))m.set(k,[]);m.get(k).push(s);}return [...m.values()].map(g=>g.sort()).sort((a,b)=>a[0]<b[0]?-1:a[0]>b[0]?1:0);}",
            'tests' => [
                ['args' => [['eat', 'tea', 'tan', 'ate', 'nat', 'bat']], 'expected' => [['ate', 'eat', 'tea'], ['bat'], ['nat', 'tan']], 'visible' => true],
                ['args' => [['']],  'expected' => [['']],  'visible' => true],
                ['args' => [['a']], 'expected' => [['a']], 'visible' => false],
                ['args' => [['cab', 'pug', 'gup', 'bac']], 'expected' => [['bac', 'cab'], ['gup', 'pug']], 'visible' => false],
            ],
        ],
        [
            'slug' => 'container-with-most-water', 'title' => 'Container With Most Water', 'difficulty' => 'medium', 'points' => $M,
            'tags' => 'arrays,two-pointers,greedy',
            'function_name' => 'maxArea',
            'description' => '<p>You are given an integer array <code>height</code> of length <code>n</code>. There are <code>n</code> vertical lines drawn such that the two endpoints of line <code>i</code> are <code>(i, 0)</code> and <code>(i, height[i])</code>.</p><p>Find two lines that, together with the x-axis, form a container that holds the most water, and return that maximum amount of water.</p><h4>Example</h4><pre><code>maxArea([1,8,6,2,5,4,8,3,7]) → 49</code></pre>',
            'starter_js' => "/**\n * @param {number[]} height\n * @return {number}\n */\nfunction maxArea(height) {\n  // TODO\n}\n",
            'solution_js' => "function maxArea(h){let l=0,r=h.length-1,best=0;while(l<r){best=Math.max(best,Math.min(h[l],h[r])*(r-l));if(h[l]<h[r])l++;else r--;}return best;}",
            'tests' => [
                ['args' => [[1, 8, 6, 2, 5, 4, 8, 3, 7]], 'expected' => 49, 'visible' => true],
                ['args' => [[1, 1]],                      'expected' => 1,  'visible' => true],
                ['args' => [[4, 3, 2, 1, 4]],             'expected' => 16, 'visible' => false],
                ['args' => [[1, 2, 1]],                   'expected' => 2,  'visible' => false],
            ],
        ],
        [
            'slug' => 'trapping-rain-water', 'title' => 'Trapping Rain Water', 'difficulty' => 'hard', 'points' => $H,
            'tags' => 'arrays,two-pointers,stack,hard-classic',
            'function_name' => 'trap',
            'description' => '<p>Given <code>n</code> non-negative integers representing an elevation map where the width of each bar is <code>1</code>, compute how much water it can trap after raining.</p><h4>Example</h4><pre><code>trap([0,1,0,2,1,0,1,3,2,1,2,1]) → 6</code></pre><h4>Constraints</h4><ul><li><code>0 ≤ n ≤ 2·10⁴</code></li></ul>',
            'starter_js' => "/**\n * @param {number[]} height\n * @return {number}\n */\nfunction trap(height) {\n  // TODO\n}\n",
            'solution_js' => "function trap(h){let l=0,r=h.length-1,lm=0,rm=0,w=0;while(l<r){if(h[l]<h[r]){lm=Math.max(lm,h[l]);w+=lm-h[l];l++;}else{rm=Math.max(rm,h[r]);w+=rm-h[r];r--;}}return w;}",
            'tests' => [
                ['args' => [[0, 1, 0, 2, 1, 0, 1, 3, 2, 1, 2, 1]], 'expected' => 6, 'visible' => true],
                ['args' => [[4, 2, 0, 3, 2, 5]],                  'expected' => 9, 'visible' => true],
                ['args' => [[]],                                  'expected' => 0, 'visible' => false],
                ['args' => [[2, 0, 2]],                           'expected' => 2, 'visible' => false],
            ],
        ],
        [
            'slug' => 'longest-valid-parentheses', 'title' => 'Longest Valid Parentheses', 'difficulty' => 'hard', 'points' => $H,
            'tags' => 'strings,dp,stack,hard-classic',
            'function_name' => 'longestValidParentheses',
            'description' => '<p>Given a string containing just the characters <code>(</code> and <code>)</code>, return the length of the longest valid (well-formed) parentheses substring.</p><h4>Examples</h4><pre><code>longestValidParentheses("(()")    → 2   // "()"\nlongestValidParentheses(")()())") → 4   // "()()"</code></pre>',
            'starter_js' => "/**\n * @param {string} s\n * @return {number}\n */\nfunction longestValidParentheses(s) {\n  // TODO\n}\n",
            'solution_js' => "function longestValidParentheses(s){const st=[-1];let best=0;for(let i=0;i<s.length;i++){if(s[i]==='(')st.push(i);else{st.pop();if(st.length===0)st.push(i);else best=Math.max(best,i-st[st.length-1]);}}return best;}",
            'tests' => [
                ['args' => ['(()'],     'expected' => 2, 'visible' => true],
                ['args' => [')()())'],  'expected' => 4, 'visible' => true],
                ['args' => [''],        'expected' => 0, 'visible' => false],
                ['args' => ['()(())'],  'expected' => 6, 'visible' => false],
                ['args' => ['()'],      'expected' => 2, 'visible' => false],
            ],
        ],
    ];
}

function seed_users(PDO $pdo): array {
    $ins = $pdo->prepare(
        'INSERT INTO users (username, email, password_hash, display_name, bio, avatar_color, rating, created_at, last_seen)
         VALUES (?, ?, ?, ?, ?, ?, 1200, ?, ?)'
    );
    $hash = password_hash('password123', PASSWORD_DEFAULT);
    $specs = [
        ['alice',   'alice@codeface.dev',   'Alice K.',  'Full-stack curious. Pair-programming enthusiast.', '#6366f1'],
        ['bob',     'bob@codeface.dev',     'Bob R.',    'Grinding one medium a day.',                       '#22c55e'],
        ['carol',   'carol@codeface.dev',   'Carol D.',  'CS junior — here for the hackathons.',             '#f59e0b'],
        ['dev_mike','mike@codeface.dev',    'Mike T.',   'Career switcher. JavaScript first, fear later.',   '#06b6d4'],
    ];
    $uids = [];
    foreach ($specs as $i => [$u, $em, $dn, $bio, $col]) {
        $ins->execute([$u, $em, $hash, $dn, $bio, $col, ts(time() - (90 - $i * 7) * 86400), ts(time() - 3600 * ($i + 1))]);
        $uids[$u] = (int)$pdo->lastInsertId();
    }
    return $uids;
}

function seed_submissions(PDO $pdo, array $uids): void {
    $solves = [
        'alice'    => ['two-sum', 'fizzbuzz', 'reverse-string', 'palindrome-number', 'climbing-stairs', 'move-zeroes', 'max-subarray', 'group-anagrams', 'container-with-most-water'],
        'bob'      => ['fizzbuzz', 'reverse-string', 'two-sum', 'palindrome-number', 'climbing-stairs', 'move-zeroes', 'max-subarray'],
        'carol'    => ['fizzbuzz', 'reverse-string', 'palindrome-number', 'two-sum', 'climbing-stairs'],
        'dev_mike' => ['fizzbuzz', 'reverse-string', 'move-zeroes'],
    ];
    $prob = [];
    foreach (db_all('SELECT id, slug, points FROM problems') as $p) $prob[$p['slug']] = $p;

    $ins = $pdo->prepare(
        "INSERT INTO submissions (user_id, problem_id, status, code, passed, total, runtime_ms, created_at)
         VALUES (?, ?, 'pass', ?, ?, ?, ?, ?)"
    );
    $ratings = [];
    $day = 40;
    foreach ($solves as $uname => $slugs) {
        $uid = $uids[$uname];
        $ratings[$uid] = 1200;
        foreach ($slugs as $slug) {
            $p = $prob[$slug];
            $total = count(json_decode(db_one('SELECT tests_json FROM problems WHERE id = ?', [$p['id']])['tests_json'], true));
            $ins->execute([$uid, $p['id'], "// {$uname}'s accepted solution for {$slug}", $total, $total, round(mt_rand(20, 900) / 10, 1), ts(time() - $day * 86400 + mt_rand(0, 40000))]);
            $ratings[$uid] += (int)$p['points'];
            $day -= 3;
        }
    }
    $up = $pdo->prepare('UPDATE users SET rating = ? WHERE id = ?');
    foreach ($ratings as $uid => $r) $up->execute([$r, $uid]);
}

function seed_hackathons(PDO $pdo, array $uids): void {
    $ins = $pdo->prepare('INSERT INTO hackathons (name, slug, description, starts_at, ends_at) VALUES (?, ?, ?, ?, ?)');
    $now = time();
    $ins->execute([
        'Arrays August Sprint', 'arrays-august-sprint',
        'A week-long sprint focused on array fundamentals — from two pointers to Kadane. Solve at your own pace, climb the board, and pair up in a room if you get stuck.',
        ts($now - 3 * 86400), ts($now + 4 * 86400),
    ]);
    $h1 = (int)$pdo->lastInsertId();
    $ins->execute([
        'String Theory Jam', 'string-theory-jam',
        'A weekend jam all about strings: anagrams, parentheses, and pattern thinking. Beginner friendly — mentors will be hanging out in the lobby room.',
        ts($now + 7 * 86400), ts($now + 9 * 86400),
    ]);
    $h2 = (int)$pdo->lastInsertId();
    $ins->execute([
        'Summer Showdown', 'summer-showdown',
        'Our very first community event. Warm-ups, stairs, and a string flip for good measure. Finished — see the results on the leaderboard.',
        ts($now - 30 * 86400), ts($now - 23 * 86400),
    ]);
    $h3 = (int)$pdo->lastInsertId();

    $link = $pdo->prepare('INSERT INTO hackathon_problems (hackathon_id, problem_id) SELECT ?, id FROM problems WHERE slug = ?');
    foreach (['two-sum', 'max-subarray', 'move-zeroes', 'container-with-most-water', 'trapping-rain-water'] as $s) $link->execute([$h1, $s]);
    foreach (['reverse-string', 'palindrome-number', 'group-anagrams', 'longest-valid-parentheses'] as $s) $link->execute([$h2, $s]);
    foreach (['fizzbuzz', 'climbing-stairs', 'reverse-string'] as $s) $link->execute([$h3, $s]);

    $join = $pdo->prepare('INSERT INTO hackathon_participants (hackathon_id, user_id) VALUES (?, ?)');
    $join->execute([$h1, $uids['alice']]);
    $join->execute([$h1, $uids['bob']]);
    $join->execute([$h2, $uids['carol']]);
    $join->execute([$h3, $uids['alice']]);
    $join->execute([$h3, $uids['bob']]);
    $join->execute([$h3, $uids['carol']]);
    $join->execute([$h3, $uids['dev_mike']]);
}

function seed_demo_room(PDO $pdo, array $uids): void {
    $problemId = (int)(db_one('SELECT id FROM problems WHERE slug = ?', ['two-sum'])['id'] ?? 0);
    $ins = $pdo->prepare('INSERT INTO rooms (code, name, owner_id, problem_id, language, is_live) VALUES (?, ?, ?, ?, ?, 1)');
    $ins->execute(['DEMO42', 'Two Sum — pair session', $uids['alice'], $problemId, 'javascript']);
    $roomId = (int)$pdo->lastInsertId();

    $content = <<<'JS'
/**
 * Two Sum — pair session
 * alice: let's do the hashmap pass
 * bob:   I'll type, you navigate
 */
function twoSum(nums, target) {
  const seen = new Map(); // value -> index
  for (let i = 0; i < nums.length; i++) {
    const need = target - nums[i];
    if (seen.has(need)) return [seen.get(need), i];
    seen.set(nums[i], i);
  }
  return [];
}
JS;
    $pad = $pdo->prepare('INSERT INTO room_pads (room_id, language, content, version, last_editor_id) VALUES (?, ?, ?, ?, ?)');
    $pad->execute([$roomId, 'javascript', $content, 4, $uids['bob']]);
    $pad->execute([$roomId, 'python', "# Python pad — runner ships for JavaScript first.\n# Notes: a dict gives O(n) lookup the same way the Map does.\n", 1, $uids['alice']]);
    $pad->execute([$roomId, 'java', "// Java pad\n", 0, null]);

    $mem = $pdo->prepare('INSERT INTO room_members (room_id, user_id, role, joined_at, last_seen) VALUES (?, ?, ?, ?, ?)');
    $mem->execute([$roomId, $uids['alice'], 'owner', ts(time() - 7200), ts(time() - 7200)]);
    $mem->execute([$roomId, $uids['bob'], 'participant', ts(time() - 7000), ts(time() - 7000)]);

    $chat = $pdo->prepare('INSERT INTO chat_messages (room_id, user_id, body, created_at) VALUES (?, ?, ?, ?)');
    $chat->execute([$roomId, $uids['alice'], 'want to try the hashmap approach?', ts(time() - 7000)]);
    $chat->execute([$roomId, $uids['bob'], 'yes — I type, you navigate', ts(time() - 6900)]);
    $chat->execute([$roomId, $uids['alice'], 'classic driver-navigator. go!', ts(time() - 6850)]);
}
