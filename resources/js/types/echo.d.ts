declare global {
    interface Events {
        '.order.updated': { order_id: number };
        '.notification.updated': { staff_user_id: number };
    }
}

export {};
