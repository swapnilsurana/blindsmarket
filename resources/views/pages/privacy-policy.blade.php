@extends('layouts.app')

@section('content')



<nav class="dsdsd" aria-label="breadcrumb">
    <div class="container">
        <ol class="breadcrumb custom-breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('home') }}">Home</a></li>
            
            <li class="breadcrumb-item active" aria-current="page"><span>Privacy Policy</span></li>
        </ol>
    </div>
</nav>


<!-- Privacy policy -->
<section class="s-term-user flat-spacing-13">
    <div class="container">
        <div class="content">
            <div class="term-item">
                <p class="term-title">
                    1. Information We Collect
                </p>
                <div class="text-wrap">
                    <p class="term-text body-text text-main">
                        At <span class="fw-medium">Blinds Market</span>, we collect both personal and non-personal
                        information to provide you with the best service possible.
                        When you visit our website, we may collect certain details about your device,
                        including your web browser, IP address, time zone, and some of the cookies installed
                        on your device. As you browse, we also collect information about the web pages or
                        products you view, referral sources (such as search engines or external websites),
                        and how you interact with our site. We call this "Device Information".
                    </p>
                    <p class="term-text body-text text-main">
                        We collect Device Information using the following technologies:
                    </p>
                    <p class="term-text body-text text-main">
                        • "Cookies" – Data files placed on your device that may include a unique identifier.  
                        • "Log files" – Track actions on the site, collecting IP address, browser type,
                        internet provider, referring/exit pages, and timestamps.  
                        • "Web beacons," "tags," and "pixels" – Electronic files that help us understand
                        browsing behavior.  
                    </p>
                    <p class="term-text body-text text-main">
                        Additionally, when you make or attempt to make a purchase through our site, we
                        collect personal details such as your name, billing/shipping address, payment
                        information (including credit card numbers), email, and phone number. We call this
                        "Order Information".
                    </p>
                </div>
            </div>

            <div class="term-item">
                <p class="term-title">
                    2. How We Use Your Information
                </p>
                <div class="text-wrap">
                    <p class="term-text body-text text-main">
                        We use the Order Information collected to fulfill purchases (processing payments,
                        arranging shipping, and sending invoices/order confirmations). Additionally, we use
                        this information to:
                    </p>
                    <p class="term-text body-text text-main">
                        • Communicate with you regarding your order or inquiries. <br>
                        • Screen for potential risks or fraudulent transactions. <br>
                        • Provide you with promotions, offers, and updates about our products and services
                        when aligned with your preferences. <br>
                        • Improve and optimize our website experience.  
                    </p>
                    <p class="term-text body-text text-main">
                        Device Information helps us detect risks (e.g., fraudulent activity) and optimize
                        our website performance by analyzing browsing patterns and measuring the success of
                        marketing campaigns.
                    </p>
                </div>
            </div>

            <div class="term-item">
                <p class="term-title">
                    3. Sharing Your Personal Information
                </p>
                <div class="text-wrap">
                    <p class="term-text body-text text-main">
                        We do not sell or trade your personal information. However, we may share your
                        information with trusted third parties to help us operate our business, such as
                        payment processors, delivery services, and IT providers.  
                    </p>
                    <p class="term-text body-text text-main">
                        We also use tools like Google Analytics to understand how customers interact with
                        our website. For details on Google’s privacy practices, visit:
                        https://www.google.com/intl/en/policies/privacy/  
                        You can opt out of Google Analytics here:
                        https://tools.google.com/dlpage/gaoptout.  
                    </p>
                    <p class="term-text body-text text-main">
                        Finally, we may share your information to comply with applicable laws, respond to
                        lawful requests (e.g., subpoenas or warrants), or protect our legal rights.
                    </p>
                </div>
            </div>

            <div class="term-item">
                <p class="term-title">
                    4. Data Retention
                </p>
                <p class="term-text body-text text-main">
                    We retain your Order Information for our records unless and until you request us to
                    delete it. This helps us manage returns, warranties, and service-related queries.
                </p>
            </div>

            <div class="term-item">
                <p class="term-title">
                    5. Your Rights
                </p>
                <p class="term-text body-text text-main">
                    Depending on your location, you may have the right to access, update, or delete your
                    personal data. You can also opt out of marketing communications or request a copy of the
                    data we store about you.  
                    Please note: You are responsible for maintaining the confidentiality of your account
                    login and password. By using our website, you confirm you are over 18 years of age and
                    that all information provided to <span class="fw-medium">Blinds Market</span> is accurate
                    and truthful.
                </p>
            </div>

            <div class="term-item">
                <p class="term-title">
                    6. Changes
                </p>
                <p class="term-text body-text text-main">
                    We may update this Privacy Policy from time to time to reflect changes in our practices,
                    services, or regulatory requirements. Updates will be posted on this page with the
                    revised “Last Updated” date.
                </p>
            </div>

            <div class="term-item">
                <p class="term-title">
                    7. Contact Us
                </p>
                <div class="text-wrap">
                    <p class="term-text body-text text-main">
                        If you have any questions, concerns, or complaints about this Privacy Policy or our
                        practices, please contact us using the details below:
                    </p>
                    <a href="mailto:contact@blindsmarket.com" class="link body-text fw-medium">
                        contact@blindsmarket.com
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>
<!-- /Privacy policy -->

@endsection