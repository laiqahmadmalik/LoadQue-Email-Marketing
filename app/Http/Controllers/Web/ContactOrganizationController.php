<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ContactOrganizationController extends Controller
{
    /**
     * Display the Categories page.
     */
    public function categories(Request $request): View
    {
        $this->authorizeCustomerUser($request);

        return view('contacts.categories', [
            'activePage' => 'categories',
        ]);
    }

    /**
     * Display contacts assigned to a specific category.
     */
    public function categoryDetails(
        Request $request,
        string $code
    ): View {
        $this->authorizeCustomerUser($request);

        return view('contacts.category-details', [
            'activePage' => 'categories',
            'categoryCode' => $code,
        ]);
    }

    /**
     * Display the Tags page.
     */
    public function tags(Request $request): View
    {
        $this->authorizeCustomerUser($request);

        return view('contacts.tags', [
            'activePage' => 'tags',
        ]);
    }

    /**
     * Allow only users belonging to a customer account.
     *
     * Company Owners, Company Admins and Employees
     * can access these pages.
     */
    private function authorizeCustomerUser(Request $request): void
    {
        $user = $request->user();

        abort_unless(
            $user instanceof User &&
            $user->customer_account_id &&
            (
                $user->isCompanyOwner() ||
                $user->isCompanyAdmin() ||
                $user->isCustomerEmployee()
            ),
            403
        );
    }
}
