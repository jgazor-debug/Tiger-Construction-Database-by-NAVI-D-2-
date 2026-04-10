CREATE TABLE transaction_history (
    history_id NUMBER GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    asset_id NUMBER,
    customer_id NUMBER,
    renter_name VARCHAR2(150),
    renter_address VARCHAR2(200),
    renter_contact VARCHAR2(20),
    payment_mode VARCHAR2(20),
    asset_brand VARCHAR2(100),
    asset_model VARCHAR2(100),
    action VARCHAR2(50), 
    action_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
COMMIT;
EXIT;
