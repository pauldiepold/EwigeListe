/** Die genutzten Optionen von `turnstile.render`. */
export type TurnstileOptions = {
  sitekey: string;
  language: string;
  theme: 'light' | 'dark' | 'auto';
  size: 'normal' | 'flexible' | 'compact';
  'response-field': boolean;
  callback: (token: string) => void;
  'expired-callback': () => void;
  'error-callback': () => void;
  'unsupported-callback': () => void;
};

export type TurnstileRender = (container: HTMLElement, options: TurnstileOptions) => string;

declare global {
  interface Window {
    /** Erst nach dem Laden der Turnstile-API vorhanden. */
    turnstile?: {
      render: TurnstileRender;
      reset: (widgetId: string) => void;
      remove: (widgetId: string) => void;
    };
    /** Von der Turnstile-API per `onload=` aufgerufen, sobald `turnstile.render` bereit ist. */
    onTurnstileLoad?: () => void;
  }
}

export type SocialiteUserData = {
  email: string;
  provider: string;
  firstName: string;
  lastName: string;
};

export type ResetPasswordProps = {
  token: string;
  email: string;
};

export type RegisterProps = {
  captchaSiteKey: string;
};

export type RegisterOrAttachProps = {
  socialiteUser: SocialiteUserData;
  existingUserEmail: string | null;
};
