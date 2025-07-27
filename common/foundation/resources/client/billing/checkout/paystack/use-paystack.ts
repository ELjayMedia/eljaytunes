import {useEffect, useRef, useState} from 'react';
import {useProducts} from '@common/billing/pricing-table/use-products';
import {useSettings} from '@ui/settings/use-settings';
import {useAuth} from '@common/auth/use-auth';

interface UsePaystackProps {
  productId?: string;
  priceId?: string;
}

export function usePaystack({productId, priceId}: UsePaystackProps) {
  const {user} = useAuth();
  const {data} = useProducts();
  const paystackLoadStarted = useRef(false);
  const [paystackIsLoaded, setPaystackIsLoaded] = useState(false);
  const {
    base_url,
    billing: {
      paystack: {enable: paystackEnabled, public_key} = {enable: false},
    },
  } = useSettings();

  useEffect(() => {
    if (!paystackEnabled || !public_key || paystackLoadStarted.current) return;
    const script = document.createElement('script');
    script.src = 'https://js.paystack.co/v1/inline.js';
    script.onload = () => setPaystackIsLoaded(true);
    document.body.appendChild(script);
    paystackLoadStarted.current = true;
  }, [public_key, paystackEnabled]);

  const openPaystack = () => {
    if (
      !paystackIsLoaded ||
      !data?.products.length ||
      !productId ||
      !priceId
    )
      return;

    const product = data.products.find(p => p.id === parseInt(productId));
    const price = product?.prices.find(p => p.id === parseInt(priceId));
    const amount = price ? Math.round(price.amount * 100) : 0;

    const handler = (window as any).PaystackPop?.setup({
      key: public_key,
      email: user?.email,
      amount,
      currency: price?.currency,
      callback: (response: any) => {
        window.location.href = `${base_url}/checkout/${productId}/${priceId}/paystack/done?reference=${response.reference}&status=success`;
      },
      onClose: () => {},
    });
    handler?.openIframe();
  };

  return {
    openPaystack,
    paystackIsEnabled: public_key != null && paystackEnabled,
  };
}
