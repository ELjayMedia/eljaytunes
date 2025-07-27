<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Paystack Payment</title>
</head>
<body>
    <form method="POST" action="{{ route('pay') }}">
        @csrf
        <button type="submit">Pay Now</button>
    </form>
</body>
</html>
