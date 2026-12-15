/**
 * Endpoint reference shown on the Developer API page. Keep in step with routes/api.php
 * and the API form requests.
 */

const paginated = (item) => ({
    data: [item],
    links: { first: '…?page=1', last: '…?page=3', prev: null, next: '…?page=2' },
    meta: { current_page: 1, last_page: 3, per_page: 20, total: 47 },
});

const pageParam = { name: 'page', in: 'query', type: 'integer', required: false, description: 'Page number. Each page holds 20 items.' };

const message = {
    id: 128,
    body: 'Habari, ujumbe wako uko tayari.',
    channel: 'sms',
    status: 'queued',
    status_label: 'Queued',
    sender_name: 'PINGO',
    recipient_count: 2,
    sent_count: 0,
    failed_count: 0,
    delivered_count: 0,
    undelivered_count: 0,
    segment_count: 1,
    credits_per_recipient: 1,
    credits_used: 2,
    scheduled_at: null,
    created_at: '2026-12-15T09:30:00.000000Z',
};

export const endpointGroups = [
    {
        name: 'Account',
        endpoints: [
            {
                id: 'me',
                method: 'GET',
                path: '/me',
                title: 'Get account',
                description: 'Returns the account that owns the token, with its SMS credit balance. Works with any token, so it is a good health check.',
                scope: null,
                params: [],
                response: { status: 200, body: { data: { id: 7, name: 'Asha Mushi', email: 'asha@example.co.tz', credits: 1250, is_admin: false } } },
            },
            {
                id: 'balance',
                method: 'GET',
                path: '/balance',
                title: 'Get credit balance',
                description: 'Current SMS credit balance and the number of credit purchases still waiting for payment.',
                scope: null,
                params: [],
                response: { status: 200, body: { data: { credits: 1250, pending_purchases: 0 } } },
            },
        ],
    },
    {
        name: 'Messages',
        endpoints: [
            {
                id: 'messages.store',
                method: 'POST',
                path: '/messages',
                title: 'Send a message',
                description: 'Queues an SMS or WhatsApp template campaign. Credits are reserved when the campaign is accepted and settled from delivery results.',
                scope: 'sms:send',
                params: [
                    { name: 'channel', type: 'string', required: true, description: '"sms" or "whatsapp".' },
                    { name: 'body', type: 'string', required: 'For SMS', description: 'Message text, up to 1,600 characters. Long messages are billed per SMS part.' },
                    { name: 'sender_name', type: 'string', required: false, description: 'One of your approved sender names. The default sender is used when omitted.' },
                    { name: 'recipients', type: 'string[]', required: true, description: '1 to 1,000 phone numbers, e.g. "0712345678" or "+255712345678".' },
                    { name: 'whatsapp_template_id', type: 'integer', required: 'For WhatsApp', description: 'ID of an approved WhatsApp template.' },
                    { name: 'template_params', type: 'string[]', required: false, description: 'Values for the WhatsApp template placeholders, up to 100 characters each.' },
                ],
                example: {
                    channel: 'sms',
                    sender_name: 'PINGO',
                    body: 'Habari, ujumbe wako uko tayari.',
                    recipients: ['0712345678', '+255755123456'],
                },
                response: { status: 201, body: { data: message } },
            },
            {
                id: 'messages.index',
                method: 'GET',
                path: '/messages',
                title: 'List campaigns',
                description: 'Your campaigns, newest first.',
                scope: 'reports:read',
                params: [pageParam],
                response: { status: 200, body: paginated({ ...message, status: 'sent', status_label: 'Sent', sent_count: 2, delivered_count: 2 }) },
            },
            {
                id: 'messages.show',
                method: 'GET',
                path: '/messages/{id}',
                title: 'Get a delivery report',
                description: 'One campaign with the delivery status of every recipient.',
                scope: 'reports:read',
                params: [{ name: 'id', in: 'path', type: 'integer', required: true, description: 'Campaign ID returned when the message was sent.' }],
                pathExample: '/messages/128',
                response: {
                    status: 200,
                    body: {
                        data: { ...message, status: 'sent', status_label: 'Sent', sent_count: 2, delivered_count: 1 },
                        recipients: [
                            { id: 901, phone_number: '255712345678', status: 'delivered', status_label: 'Delivered', gateway_message_id: 'tx-8f2c', error: null, error_code: null, sent_at: '2026-12-15T09:30:04.000000Z', delivered_at: '2026-12-15T09:30:09.000000Z', status_updated_at: '2026-12-15T09:30:09.000000Z' },
                        ],
                    },
                },
            },
        ],
    },
    {
        name: 'One-time passcodes',
        endpoints: [
            {
                id: 'otp.send',
                method: 'POST',
                path: '/otp/send',
                title: 'Send a passcode',
                description: 'Sends a 6-digit passcode by SMS or WhatsApp. A number can receive at most 3 passcodes in 10 minutes and 10 a day.',
                scope: 'otp:send',
                params: [
                    { name: 'phone_number', type: 'string', required: true, description: 'Number to send the passcode to.' },
                    { name: 'channel', type: 'string', required: false, description: '"sms" (default) or "whatsapp".' },
                    { name: 'brand_name', type: 'string', required: false, description: 'Name shown in the passcode message, e.g. your app name.' },
                    { name: 'sender_name', type: 'string', required: false, description: 'One of your approved sender names.' },
                ],
                example: { phone_number: '0712345678', channel: 'sms', brand_name: 'Duka Langu' },
                response: { status: 201, body: { data: { sent: true, channel: 'sms', credits_charged: 1 } } },
            },
            {
                id: 'otp.verify',
                method: 'POST',
                path: '/otp/verify',
                title: 'Verify a passcode',
                description: 'Checks the passcode the person typed in. Returns 422 when it is wrong or expired.',
                scope: 'otp:send',
                params: [
                    { name: 'phone_number', type: 'string', required: true, description: 'The number the passcode was sent to.' },
                    { name: 'code', type: 'integer', required: true, description: 'The 6-digit passcode.' },
                ],
                example: { phone_number: '+255712345678', code: 482913 },
                response: { status: 200, body: { data: { verified: true } } },
            },
        ],
    },
    {
        name: 'Contacts',
        endpoints: [
            {
                id: 'contacts.index',
                method: 'GET',
                path: '/contacts',
                title: 'List contacts',
                description: 'Your contacts, newest first.',
                scope: 'contacts:manage',
                params: [pageParam],
                response: { status: 200, body: paginated({ id: 44, name: 'Juma Hassan', phone_number: '+255712345678', created_at: '2026-12-14T16:02:11.000000Z' }) },
            },
            {
                id: 'contacts.store',
                method: 'POST',
                path: '/contacts',
                title: 'Create a contact',
                description: 'Adds a contact. Numbers are stored in international format, and each number can only be saved once.',
                scope: 'contacts:manage',
                params: [
                    { name: 'name', type: 'string', required: true, description: 'Contact name, up to 255 characters.' },
                    { name: 'phone_number', type: 'string', required: true, description: 'Phone number, e.g. "0712345678".' },
                ],
                example: { name: 'Juma Hassan', phone_number: '0712345678' },
                response: { status: 201, body: { data: { id: 45, name: 'Juma Hassan', phone_number: '+255712345678', created_at: '2026-12-15T09:30:00.000000Z' } } },
            },
        ],
    },
    {
        name: 'Voice',
        endpoints: [
            {
                id: 'voice.callouts',
                method: 'POST',
                path: '/voice/callouts',
                title: 'Start a voice call-out',
                description: 'Calls each recipient and reads your message aloud. Calls can only be placed to Tanzanian numbers. Credits are held until the calls finish.',
                scope: 'voice:send',
                params: [
                    { name: 'name', type: 'string', required: true, description: 'A label for the call-out, up to 100 characters.' },
                    { name: 'message', type: 'string', required: true, description: 'Text to read out, up to 500 characters.' },
                    { name: 'language', type: 'string', required: false, description: '"sw" (default) or "en".' },
                    { name: 'recipients', type: 'object[]', required: true, description: '1 to 10,000 recipients.' },
                    { name: 'recipients[].to', type: 'string', required: true, description: 'Tanzanian phone number.' },
                    { name: 'recipients[].vars', type: 'object', required: false, description: 'Values for placeholders in the message.' },
                ],
                example: {
                    name: 'Payment reminder',
                    language: 'sw',
                    message: 'Habari, kumbusho la malipo yako.',
                    recipients: [{ to: '0712345678' }],
                },
                response: { status: 201, body: { data: { id: 19, reference: 'pingo-api-6f1d2c4e-0b7a-4c55-9a1e-3d8b2f7c9e10', callout_id: 'vc_7Kq2', status: 'queued', credits_held: 5 } } },
            },
        ],
    },
    {
        name: 'Credits',
        endpoints: [
            {
                id: 'credits.transactions',
                method: 'GET',
                path: '/credits/transactions',
                title: 'List credit transactions',
                description: 'Every credit movement on your account: purchases, sends, refunds and adjustments.',
                scope: 'reports:read',
                params: [pageParam],
                response: { status: 200, body: paginated({ id: 311, type: 'sms_sent', amount: -2, balance_after: 1248, description: 'SMS campaign #128', created_at: '2026-12-15T09:30:00.000000Z' }) },
            },
        ],
    },
];

export const errorCodes = [
    { status: 401, title: 'Unauthenticated', description: 'The token is missing, wrong, revoked or expired.' },
    { status: 402, title: 'Insufficient credits', description: 'Not enough credits. The response includes "required" and "available".' },
    { status: 403, title: 'Forbidden', description: 'The token does not have the permission this endpoint needs.' },
    { status: 404, title: 'Not found', description: 'The resource does not exist or belongs to another account.' },
    { status: 422, title: 'Validation failed', description: 'A field is missing or invalid. "errors" lists the message for each field.' },
    { status: 429, title: 'Too many requests', description: 'Rate limit reached. Wait for the number of seconds in the Retry-After header.' },
];

const json = (value) => JSON.stringify(value, null, 2);

const indent = (text, spaces) => text.split('\n').join(`\n${' '.repeat(spaces)}`);

const phpArray = (value, depth = 0) => {
    const pad = '    '.repeat(depth + 1);
    const end = '    '.repeat(depth);

    if (Array.isArray(value)) {
        return `[\n${value.map((item) => `${pad}${phpArray(item, depth + 1)},`).join('\n')}\n${end}]`;
    }

    if (value && typeof value === 'object') {
        return `[\n${Object.entries(value).map(([key, item]) => `${pad}'${key}' => ${phpArray(item, depth + 1)},`).join('\n')}\n${end}]`;
    }

    return typeof value === 'string' ? `'${value.replaceAll("'", "\\'")}'` : String(value);
};

const pythonValue = (value) => json(value).replaceAll(': true', ': True').replaceAll(': false', ': False').replaceAll(': null', ': None');

export const languages = [
    { id: 'curl', label: 'cURL' },
    { id: 'javascript', label: 'JavaScript' },
    { id: 'php', label: 'PHP' },
    { id: 'python', label: 'Python' },
];

/**
 * Builds a ready-to-run request sample for an endpoint.
 */
export function requestSample(endpoint, language, baseUrl) {
    const url = `${baseUrl}${endpoint.pathExample ?? endpoint.path}`;
    const body = endpoint.example;
    const method = endpoint.method;

    if (language === 'curl') {
        return [
            `curl -X ${method} ${url} \\`,
            '  -H "Authorization: Bearer $PINGO_TOKEN" \\',
            `  -H "Accept: application/json"${body ? ' \\' : ''}`,
            ...(body ? ['  -H "Content-Type: application/json" \\', `  -d '${indent(json(body), 4)}'`] : []),
        ].join('\n');
    }

    if (language === 'javascript') {
        return [
            `const response = await fetch('${url}', {`,
            `  method: '${method}',`,
            '  headers: {',
            '    Authorization: `Bearer ${process.env.PINGO_TOKEN}`,',
            "    Accept: 'application/json',",
            ...(body ? ["    'Content-Type': 'application/json',"] : []),
            '  },',
            ...(body ? [`  body: JSON.stringify(${indent(json(body), 2)}),`] : []),
            '});',
            '',
            'const result = await response.json();',
        ].join('\n');
    }

    if (language === 'php') {
        return [
            'use Illuminate\\Support\\Facades\\Http;',
            '',
            "$response = Http::withToken(env('PINGO_TOKEN'))",
            '    ->acceptJson()',
            `    ->${method.toLowerCase()}('${url}'${body ? `, ${indent(phpArray(body), 4)}` : ''});`,
            '',
            '$result = $response->json();',
        ].join('\n');
    }

    return [
        'import os',
        'import requests',
        '',
        `response = requests.${method.toLowerCase()}(`,
        `    "${url}",`,
        '    headers={',
        '        "Authorization": f"Bearer {os.environ[\'PINGO_TOKEN\']}",',
        '        "Accept": "application/json",',
        '    },',
        ...(body ? [`    json=${indent(pythonValue(body), 4)},`] : []),
        ')',
        '',
        'result = response.json()',
    ].join('\n');
}

export const responseSample = (endpoint) => json(endpoint.response.body);
