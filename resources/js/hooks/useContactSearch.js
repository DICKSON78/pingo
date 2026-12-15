import axios from 'axios';
import { useCallback, useEffect, useRef, useState } from 'react';

const DEBOUNCE_MS = 300;

/**
 * Pages through the user's contacts on the server, one page at a time.
 * Typing is debounced and a newer request cancels the one still in flight,
 * so a slow answer can never overwrite a newer one.
 */
export default function useContactSearch({ listId = null, memberOf = null, limit = 25 } = {}) {
    const [search, setSearchValue] = useState('');
    const [debouncedSearch, setDebouncedSearch] = useState('');
    const [page, setPage] = useState(1);
    const [contacts, setContacts] = useState([]);
    const [pagination, setPagination] = useState({ page: 1, limit, total: 0, total_pages: 1 });
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState(null);
    const [reloadToken, setReloadToken] = useState(0);
    const controllerRef = useRef(null);

    useEffect(() => {
        const timer = setTimeout(() => setDebouncedSearch(search.trim()), DEBOUNCE_MS);

        return () => clearTimeout(timer);
    }, [search]);

    useEffect(() => {
        controllerRef.current?.abort();
        const controller = new AbortController();
        controllerRef.current = controller;
        setLoading(true);

        axios
            .get(route('contacts.search'), {
                params: {
                    search: debouncedSearch || undefined,
                    list_id: listId || undefined,
                    member_of: memberOf || undefined,
                    page,
                    limit,
                },
                signal: controller.signal,
            })
            .then((response) => {
                setContacts(response.data.data);
                setPagination(response.data.pagination);
                setError(null);
                setLoading(false);
            })
            .catch((requestError) => {
                if (axios.isCancel(requestError)) {
                    return;
                }
                setError('Contacts could not be loaded. Try again.');
                setLoading(false);
            });

        return () => controller.abort();
    }, [debouncedSearch, page, listId, memberOf, limit, reloadToken]);

    const setSearch = useCallback((value) => {
        setSearchValue(value);
        setPage(1);
    }, []);

    const reload = useCallback(() => setReloadToken((value) => value + 1), []);

    return { search, setSearch, debouncedSearch, page, setPage, contacts, pagination, loading, error, reload };
}
