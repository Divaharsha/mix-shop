import http from './http';

/**
 * Reusable REST client for a resource endpoint. Specific APIs extend it
 * with their own extra actions (see services.js).
 */
export default class ApiResource {
    constructor(endpoint) {
        this.endpoint = endpoint;
    }

    url(id = null, suffix = '') {
        return [this.endpoint, id, suffix].filter((p) => p !== null && p !== '').join('/');
    }

    async list(params = {}) {
        return (await http.get(this.url(), { params })).data;
    }

    async find(id) {
        return (await http.get(this.url(id))).data;
    }

    async create(payload) {
        return (await http.post(this.url(), payload)).data;
    }

    async update(id, payload) {
        return (await http.put(this.url(id), payload)).data;
    }

    async remove(id) {
        return (await http.delete(this.url(id))).data;
    }
}
