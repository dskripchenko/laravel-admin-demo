<?php

namespace Database\Seeders;

use Dskripchenko\LaravelAdminWiki\Enums\SpaceType;
use Dskripchenko\LaravelAdminWiki\Models\Page;
use Dskripchenko\LaravelAdminWiki\Models\Space;
use Dskripchenko\LaravelAdminWiki\Services\PageHelp;
use Dskripchenko\LaravelAdminWiki\Services\PageTree;
use Illuminate\Database\Seeder;

/**
 * A small wiki about the stand itself. Some pages are the help of a screen
 * (their help key names it), so the mascot answers "Help" on the overview, the
 * orders and the processes with a card taken from here.
 */
class WikiSeeder extends Seeder
{
    public function run(): void
    {
        $tree = app(PageTree::class);
        $help = app(PageHelp::class);

        $space = $tree->createSpace('DEMO', 'The demo stand', SpaceType::Team, 'How the stand works and how to use what it shows.');

        $welcome = $tree->createPage($space, 'Welcome', $this->welcome());
        $this->page($tree, $help, $space, 'The overview', $this->overview(), 'dashboard', $welcome);
        $this->page($tree, $help, $space, 'Working with orders', $this->orders(), 'r/orders', $welcome);
        $this->page($tree, $help, $space, 'Order fulfilment: what the diagram shows', $this->instances(), 'r/process-instances', $welcome);
        $this->page($tree, $help, $space, 'Incidents: what to do when a process waits for you', $this->incidents(), 'r/process-incidents', $welcome);
        $this->page($tree, $help, $space, 'Your mascot', $this->mascot(), 'screens/mascot', $welcome);
        $this->page($tree, $help, $space, 'The wiki', $this->wiki(), 'screens/wiki', $welcome);
    }

    private function page(PageTree $tree, PageHelp $help, Space $space, string $title, string $body, string $helpKey, Page $parent): void
    {
        $page = $tree->createPage($space, $title, $body, parent: $parent);
        $help->assign($page, $helpKey);
    }

    private function welcome(): string
    {
        return <<<'MD'
# Welcome to the demo stand

This is a live copy of [Laravel Admin](https://github.com/dskripchenko/laravel-admin) with its sister packages.
Everything here is real: you can change data, move cards, resolve incidents and edit this page.
The stand goes back to its seed every hour, so nothing you do stays.

## What to try

| Where | What you see |
|---|---|
| **Overview** | The dashboard of a shop: revenue, orders and customers |
| **Shop** | Orders, products, categories and customers |
| **Blog** | Posts, tags and the media library |
| **Boards** | Collaborative boards that several people draw on |
| **Processes** | Order fulfilment as a process: a diagram, what each order waits for, incidents |
| **Wiki** | The page you are reading |
| **Mascot** | The character in the corner: click it for the help of the screen |

## Accounts

The login page offers three accounts. The Administrator sees everything, the Editor works with the
catalog, the blog and this wiki, and the Viewer can look but not change.

Pages of this wiki that explain a screen appear as a card when you click the mascot and choose **Help**.
MD;
    }

    private function overview(): string
    {
        return <<<'MD'
# The overview

The first screen of the panel. It shows the shop at a glance: revenue over the chosen period, the number of
orders, the new customers and the best-selling products.

- The period switch above the cards changes every card at once.
- A card with a small arrow opens the list it counts.
- The ring in the top bar is the search of the panel: press **Ctrl+K** (**⌘K** on a Mac) to find an order, a
  post or a page of this wiki.
MD;
    }

    private function orders(): string
    {
        return <<<'MD'
# Working with orders

**Shop → Orders** lists every order with its status. An order moves along its flow only: pending, paid, shipped,
delivered; it can be cancelled or refunded on the way.

- Filter by status, date or customer with the bar above the table, and save a view you use often.
- A row opens the order. Changing the status there or with the row action stamps its date once.
- The newest orders also run as processes: see [Order fulfilment](/admin/r/process-instances).
MD;
    }

    private function instances(): string
    {
        return <<<'MD'
# Order fulfilment: what the diagram shows

Every order of the stand runs the process *order-fulfilment*: the stock is reserved, the card is charged, the
parcel is packed and shipped, and the order is delivered.

Open **Processes → Process instances** and click an identifier to see its page:

- the **diagram** marks the state the order stands in;
- **Waits for** lists what must happen next, such as the warehouse packing the parcel, or a timer;
- the **context** is the data the process carries (the order, the customer, the total);
- the **journal** tells every step with its time.

An instance that waits for a person is not stuck: it simply needs an event. Operators send it with the row
actions on the list.
MD;
    }

    private function incidents(): string
    {
        return <<<'MD'
# Incidents: what to do when a process waits for you

An incident means the engine cannot go on without a person. On the stand two orders stand on one: the warehouse
reported the items as out of stock.

1. Open **Processes → Process incidents**; the open ones come first.
2. Read the reason and the journal of the instance.
3. Settle it with **Resolve**, and write what you did. The reason goes into the journal of the instance.

The top bar shows the number of open incidents, and the mascot wears a badge while there are any.
MD;
    }

    private function mascot(): string
    {
        return <<<'MD'
# Your mascot

The character in the corner reacts to what you do: it follows a long request, gets happy when you save and
sleeps when you leave. Click it for a menu with the help of the current screen and the search.

Open **Mascot** in the menu to choose the character, how lively it is and which reactions it makes. The
administrator sets the defaults in **System → Mascot settings**.

The mascot does not read what you type or what the panel shows. It hears only that something happened.
MD;
    }

    private function wiki(): string
    {
        return <<<'MD'
# The wiki

Pages live in spaces and form a tree. **Edit** opens the editor, **Save draft** keeps your work, **Publish**
writes a new version. Every version can be compared with another and restored.

Any page can be the help of a screen: open **More → Help for a screen** and type its key, for example
`r/orders`. The mascot then shows the first paragraph of the page as the help of that screen.
MD;
    }
}
