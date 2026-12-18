<?php
/**
 * Starter snippets for code mode, a few per language.
 * Loaded by includes/db.php the first time the app runs (and once more
 * whenever $snippet_pack_version there is bumped).
 *
 * Rules for adding one:
 *  - real line breaks and 4-space indents, exactly as you'd type it
 *  - keep it short enough to finish in a minute or so
 */
return [
    // ---------- JavaScript ----------
    ['language' => 'javascript', 'difficulty' => 'easy', 'code' => "const sum = (a, b) => a + b;\nconsole.log(sum(5, 10));"],
    ['language' => 'javascript', 'difficulty' => 'medium', 'code' => <<<'CODE'
const debounce = (fn, delay = 300) => {
    let timer = null;
    return (...args) => {
        clearTimeout(timer);
        timer = setTimeout(() => fn(...args), delay);
    };
};
CODE],
    ['language' => 'javascript', 'difficulty' => 'medium', 'code' => <<<'CODE'
async function fetchUser(id) {
    const res = await fetch(`/api/users/${id}`);
    if (!res.ok) {
        throw new Error(`Request failed: ${res.status}`);
    }
    return res.json();
}
CODE],
    ['language' => 'javascript', 'difficulty' => 'hard', 'code' => <<<'CODE'
const groupBy = (items, key) =>
    items.reduce((acc, item) => {
        (acc[item[key]] ||= []).push(item);
        return acc;
    }, {});

const top = Object.entries(groupBy(users, "role"))
    .filter(([, list]) => list.length > 2)
    .map(([role]) => role);
CODE],

    // ---------- Python ----------
    ['language' => 'python', 'difficulty' => 'easy', 'code' => "def get_even_numbers(numbers):\n    return [n for n in numbers if n % 2 == 0]"],
    ['language' => 'python', 'difficulty' => 'medium', 'code' => <<<'CODE'
def word_count(path):
    counts = {}
    with open(path, encoding="utf-8") as f:
        for line in f:
            for word in line.lower().split():
                counts[word] = counts.get(word, 0) + 1
    return sorted(counts.items(), key=lambda kv: -kv[1])[:10]
CODE],
    ['language' => 'python', 'difficulty' => 'medium', 'code' => <<<'CODE'
class Stack:
    def __init__(self):
        self._items = []

    def push(self, item):
        self._items.append(item)

    def pop(self):
        if not self._items:
            raise IndexError("pop from empty stack")
        return self._items.pop()
CODE],
    ['language' => 'python', 'difficulty' => 'hard', 'code' => <<<'CODE'
def binary_search(arr, target):
    lo, hi = 0, len(arr) - 1
    while lo <= hi:
        mid = (lo + hi) // 2
        if arr[mid] == target:
            return mid
        if arr[mid] < target:
            lo = mid + 1
        else:
            hi = mid - 1
    return -1
CODE],

    // ---------- PHP ----------
    ['language' => 'php', 'difficulty' => 'medium', 'code' => "public function get_user_by_id(\$id) {\n    \$stmt = \$this->db->prepare(\"SELECT * FROM users WHERE id = ?\");\n    \$stmt->execute([\$id]);\n    return \$stmt->fetch();\n}"],
    ['language' => 'php', 'difficulty' => 'easy', 'code' => <<<'CODE'
function slugify(string $title): string {
    $slug = strtolower(trim($title));
    $slug = preg_replace('/[^a-z0-9]+/', '-', $slug);
    return trim($slug, '-');
}
CODE],
    ['language' => 'php', 'difficulty' => 'medium', 'code' => <<<'CODE'
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = filter_input(INPUT_POST, 'email', FILTER_VALIDATE_EMAIL);
    if (!$email) {
        $errors[] = 'Please enter a valid email.';
    }
    $hash = password_hash($_POST['password'], PASSWORD_DEFAULT);
}
CODE],
    ['language' => 'php', 'difficulty' => 'hard', 'code' => <<<'CODE'
$totals = array_reduce($orders, function ($carry, $order) {
    $key = $order['customer_id'];
    $carry[$key] = ($carry[$key] ?? 0) + $order['amount'];
    return $carry;
}, []);
arsort($totals);
echo json_encode(array_slice($totals, 0, 5, true));
CODE],

    // ---------- C++ ----------
    ['language' => 'cpp', 'difficulty' => 'medium', 'code' => "#include <iostream>\nint main() {\n    std::cout << \"Hello KeySprint!\" << std::endl;\n    return 0;\n}"],
    ['language' => 'cpp', 'difficulty' => 'medium', 'code' => <<<'CODE'
#include <vector>
#include <algorithm>

int maxElement(const std::vector<int>& nums) {
    if (nums.empty()) return -1;
    return *std::max_element(nums.begin(), nums.end());
}
CODE],
    ['language' => 'cpp', 'difficulty' => 'hard', 'code' => <<<'CODE'
template <typename T>
void bubbleSort(std::vector<T>& a) {
    for (size_t i = 0; i + 1 < a.size(); ++i) {
        for (size_t j = 0; j + 1 < a.size() - i; ++j) {
            if (a[j] > a[j + 1]) std::swap(a[j], a[j + 1]);
        }
    }
}
CODE],
    ['language' => 'cpp', 'difficulty' => 'hard', 'code' => <<<'CODE'
struct Node {
    int value;
    Node* next = nullptr;
    explicit Node(int v) : value(v) {}
};

Node* reverse(Node* head) {
    Node* prev = nullptr;
    while (head != nullptr) {
        Node* next = head->next;
        head->next = prev;
        prev = head;
        head = next;
    }
    return prev;
}
CODE],

    // ---------- SQL ----------
    ['language' => 'sql', 'difficulty' => 'hard', 'code' => "SELECT u.username, COUNT(r.id) AS test_count FROM users u JOIN typing_results r ON u.id = r.user_id GROUP BY u.id HAVING COUNT(r.id) > 5 ORDER BY COUNT(r.id) DESC;"],
    ['language' => 'sql', 'difficulty' => 'easy', 'code' => <<<'CODE'
SELECT name, email, created_at
FROM customers
WHERE city = 'Jaipur' AND created_at >= '2026-01-01'
ORDER BY created_at DESC
LIMIT 20;
CODE],
    ['language' => 'sql', 'difficulty' => 'medium', 'code' => <<<'CODE'
CREATE TABLE orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    customer_id INT NOT NULL,
    amount DECIMAL(10, 2) DEFAULT 0.00,
    status ENUM('new', 'paid', 'shipped') DEFAULT 'new',
    FOREIGN KEY (customer_id) REFERENCES customers (id)
);
CODE],
    ['language' => 'sql', 'difficulty' => 'hard', 'code' => <<<'CODE'
UPDATE products p
JOIN (
    SELECT product_id, SUM(quantity) AS sold
    FROM order_items
    GROUP BY product_id
) s ON s.product_id = p.id
SET p.stock = p.stock - s.sold
WHERE p.stock >= s.sold;
CODE],
];
