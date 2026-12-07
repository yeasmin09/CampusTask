# CampusTask — Frontend UI/UX Component & Design Guide
**Theme:** Midnight Navy (`#0B1028`) + Champagne Gold (`#E6C27A`) | **Font:** Poppins

This reference guide provides HTML snippets and class definitions for all UI components. Person A can use these classes across their pages (`index.php`, `register.php`, `student/tasks.php`, `student/task-details.php`, `student/post-task.php`, `student/profile.php`, etc.) for seamless design alignment.

---

## 1. Standard Page Template

Every standard page should define `$page_title` and include the shared header and footer:

```php
<?php
$page_title = 'Page Name';
require_once __DIR__ . '/includes/header.php';
?>

<!-- Your page content here inside standard container or custom layout -->
<div class="container" style="margin: 24px auto 60px;">
    <h1 style="color: var(--white); font-weight: 800;">Headline</h1>
</div>

<?php
require_once __DIR__ . '/includes/footer.php';
?>
```

*Note: For full-width landing pages (like `index.php`), declare `$full_width_layout = true;` before `header.php`.*

---

## 2. How to Include 3D Hero Art

The 3D Hero Art component is located in `includes/hero-art.php`. It scales responsively and features mouse parallax and floating keyframes:

```php
<div class="ct-hero">
    <div>
        <h1 class="ct-hero-title">Find Your Next <span class="text-gold">Task</span></h1>
    </div>
    <div>
        <?php include __DIR__ . '/includes/hero-art.php'; ?>
    </div>
</div>
```

---

## 3. Component Classes & HTML Examples

### A. Pill Buttons
```html
<a href="#" class="ct-pill ct-pill--gold">Gold Action &rarr;</a>
<a href="#" class="ct-pill ct-pill--outline">Outline Action</a>
<a href="#" class="ct-pill ct-pill--dark">Dark Pill</a>
<button class="ct-pill ct-pill--gold ct-pill--sm">Small Button</button>
<button class="btn-circle-gold" aria-label="View task">&rarr;</button>
```

### B. Standard White Card on Dark Canvas
```html
<div class="ct-card sr">
    <h3 style="color: var(--ink); margin-bottom: 8px;">Card Heading</h3>
    <p style="color: var(--muted-dark); margin: 0;">Description or card body text.</p>
</div>
```

### C. Task Card (Marketplace & Grids)
```html
<div class="ct-task-card sr">
    <div class="ct-task-card-header">
        <span class="ct-tag">Graphic Design</span>
        <span class="status-badge status-open">Open</span>
    </div>
    <div class="ct-task-title"><a href="#">Design a Presentation</a></div>
    <div class="ct-task-desc">Need a 10-slide PowerPoint slide deck for course thesis.</div>
    <div class="ct-task-divider"></div>
    <div class="ct-task-footer">
        <div class="ct-task-meta">
            <div class="ct-avatar-circle">RA</div>
            <div class="ct-task-price">৳800 <span>BDT</span></div>
        </div>
        <a href="#" class="btn-circle-gold">&rarr;</a>
    </div>
</div>
```

### D. Tags & Status Badges
```html
<!-- Category / Topic Tag -->
<span class="ct-tag">Web Development</span>

<!-- Status Badges -->
<span class="status-badge status-open">Open</span>
<span class="status-badge status-in-progress"><span class="pulse-dot"></span> In Progress</span>
<span class="status-badge status-completed">Completed</span>
<span class="status-badge status-cancelled">Cancelled</span>
```

### E. Floating Glass Cards
```html
<div class="ct-glass-card float-3" data-parallax-depth="25">
    <h4 style="color: var(--gold); margin-bottom: 6px;">⚡ Verified Milestone</h4>
    <p style="color: var(--ivory); margin: 0;">100% Peer-reviewed deliverable.</p>
</div>
```

### F. Forms & Inputs
```html
<div class="form-group">
    <label for="task_title" class="form-label">Task Title</label>
    <input type="text" id="task_title" name="title" class="form-control" placeholder="e.g. Design a Poster" required>
</div>

<!-- Password with Animated Visibility Toggle -->
<div class="form-group">
    <label for="password" class="form-label">Password</label>
    <div class="input-group-password">
        <input type="password" id="password" name="password" class="form-control" placeholder="••••••••" required>
        <button type="button" class="password-toggle" data-target="password">👁️</button>
    </div>
</div>
```

### G. Responsive Tables
```html
<div class="table-responsive">
    <table class="ct-table">
        <thead>
            <tr><th>Task</th><th>Category</th><th>Budget</th><th style="text-align:right;">Action</th></tr>
        </thead>
        <tbody>
            <tr>
                <td><strong>Research Paper</strong></td>
                <td>Academic Writing</td>
                <td style="font-weight:700;">৳1,200</td>
                <td style="text-align:right;"><a href="#" class="ct-pill ct-pill--gold ct-pill--sm">View</a></td>
            </tr>
        </tbody>
    </table>
</div>
```

### H. Dashboard Sidebar & Layout
```html
<div class="dash-layout">
    <aside class="dash-sidebar">
        <ul class="dash-nav-list">
            <li><a href="#" class="dash-nav-link active"><span>📊</span> Dashboard</a></li>
            <li><a href="#" class="dash-nav-link"><span>🔍</span> Marketplace</a></li>
            <li><a href="#" class="dash-nav-link"><span>✏️</span> Post a Task</a></li>
        </ul>
    </aside>
    <main class="dash-main">
        <!-- Main Dashboard Content -->
    </main>
</div>
```

### I. 5 Colored Stat Cards (Count-Up Animation)
```html
<div class="stat-cards-grid sr sr-stagger">
    <div class="ct-stat-card stat-gold"><div class="ct-stat-number" data-count="12">12</div><div class="ct-stat-label">Posted Tasks</div></div>
    <div class="ct-stat-card stat-ivory"><div class="ct-stat-number" data-count="8">8</div><div class="ct-stat-label">Applications</div></div>
    <div class="ct-stat-card stat-rose"><div class="ct-stat-number" data-count="5">5</div><div class="ct-stat-label">Accepted Gigs</div></div>
    <div class="ct-stat-card stat-lavender"><div class="ct-stat-number" data-count="14">14</div><div class="ct-stat-label">Completed</div></div>
    <div class="ct-stat-card stat-steel"><div class="ct-stat-number" data-count="3">3</div><div class="ct-stat-label">Pending</div></div>
</div>
```

### J. Section Layouts: Hero, Step Numbers & CTA Band
```html
<!-- Hero Title -->
<h1 class="ct-hero-title">Get Your Tasks Done By <span class="text-gold">Talented</span> Student Helpers</h1>

<!-- How it works (Big Outlined Numbers 01–04) -->
<div class="ct-steps-grid">
    <div class="ct-step-card"><div class="ct-step-num">01</div><div class="ct-step-title">Post</div><div class="ct-step-desc">Describe your task.</div></div>
    <div class="ct-step-card"><div class="ct-step-num">02</div><div class="ct-step-title">Apply</div><div class="ct-step-desc">Find matching gigs.</div></div>
</div>

<!-- Gold CTA Band -->
<div class="ct-cta-band sr">
    <div><h2>Ready to post your first task?</h2><p>Connect with student talent on campus today.</p></div>
    <a href="#" class="ct-pill ct-pill--dark">Create Brief &rarr;</a>
</div>
```

---

## 4. Animation Classes & Data Attributes

| Selector / Class | Purpose | Usage / Example |
| :--- | :--- | :--- |
| `.sr` | Scroll Reveal (fades & slides up on scroll) | `<div class="ct-card sr">` |
| `.sr-stagger` | Automatically staggers children reveal (80ms intervals) | `<div class="stat-cards-grid sr sr-stagger">` |
| `[data-count="N"]` | Triggers animated counter from 0 to N | `<div class="ct-stat-number" data-count="45">45</div>` |
| `[data-parallax-depth="N"]` | Moves item with mouse cursor in 3D parallax | `<div data-parallax-depth="30">` |
| `.float-1` to `.float-5` | Smooth GPU-accelerated continuous floating keyframes | `<div class="ct-glass-card float-2">` |
| `.breathe` | Subtle scale breathing effect for spheres/circles | `<div class="breathe">` |
| `.pulse-dot` | Gentle pulse beacon (amber dot for IN_PROGRESS) | `<span class="pulse-dot"></span>` |
