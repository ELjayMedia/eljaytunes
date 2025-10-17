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
  const {base_url: baseUrl, billing} = useSettings();
  const paystackConfig = billing?.paystack as
    | {enable?: boolean; public_key?: string}
    | undefined;
  const paystackEnabled = paystackConfig?.enable ?? false;
  const publicKey = paystackConfig?.public_key;

  useEffect(() => {
    if (!paystackEnabled || !publicKey || paystackLoadStarted.current) return;
    const script = document.createElement('script');
    script.src = 'https://js.paystack.co/v1/inline.js';
    script.onload = () => setPaystackIsLoaded(true);
    document.body.appendChild(script);
    paystackLoadStarted.current = true;
  }, [publicKey, paystackEnabled]);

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
      key: publicKey,
      email: user?.email,
      amount,
      currency: price?.currency,
      callback: (response: any) => {
        window.location.href = `${baseUrl}/checkout/${productId}/${priceId}/paystack/done?reference=${response.reference}&status=success`;
      },
      onClose: () => {},
    });
    handler?.openIframe();
  };

  return {
    openPaystack,
    paystackIsEnabled: publicKey != null && paystackEnabled,
  };
}
